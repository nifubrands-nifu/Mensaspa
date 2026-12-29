<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemUsage;
use App\Models\Product;
use App\Models\Service;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;

/**
 * What a treatment really uses. Each service can have a recipe (20 ml of oil, 2 towels). When a service goes on a ticket the
 * recipe is copied onto it as the STANDARD amount; the therapist can change the ACTUAL amount at the till, or add a product the
 * recipe does not list. The actual amount is what comes off stock when the sale is paid, and it is what the yield reports compare
 * against the standard, per product and per therapist.
 */
class UsageService
{
    /** Copy the recipe onto a new ticket line. */
    public function seed(OrderItem $it): void
    {
        if ($it->type !== 'service' || ! $it->service_id) {
            return;
        }
        $svc = Service::withTrashed()->with('consumables.product')->find($it->service_id);
        foreach ($svc?->consumables ?? [] as $c) {
            if (! $c->product) {
                continue;
            }
            $qty = $this->recipeQty($c, $svc, $it);
            OrderItemUsage::create([
                'order_item_id' => $it->id, 'order_id' => $it->order_id, 'product_id' => $c->product_id, 'service_id' => $svc->id, 'staff_id' => $it->staff_id,
                'standard_qty' => $qty, 'actual_qty' => $qty, 'extra' => false, 'unit_cost_cents' => (int) $c->product->cost_cents,
            ]);
        }
    }

    private function recipeQty($c, Service $svc, OrderItem $it): float
    {
        $f = 1.0;
        if ($c->scale_by_duration && $svc->duration_min > 0 && $it->duration_min) {
            $f = $it->duration_min / $svc->duration_min;   // a 90 minute session uses 1.5 times the 60 minute amount
        }

        return round($c->qty * max(1, (int) $it->qty) * $f, 3);
    }

    /** Quantity or therapist changed on the line: bring the recipe rows along. Rows the therapist edited keep their number. */
    public function resync(OrderItem $it): void
    {
        $svc = $it->service_id ? Service::withTrashed()->with('consumables')->find($it->service_id) : null;
        foreach ($it->usages()->get() as $u) {
            $u->staff_id = $it->staff_id;
            if (! $u->extra && $svc && ! $it->usage_confirmed_at) {
                $c = $svc->consumables->firstWhere('product_id', $u->product_id);
                if ($c) {
                    $edited = abs($u->actual_qty - $u->standard_qty) > 0.0005;
                    $u->standard_qty = $this->recipeQty($c, $svc, $it);
                    if (! $edited) {
                        $u->actual_qty = $u->standard_qty;
                    }
                }
            }
            $u->save();
        }
    }

    /**
     * rows: [{product_id, qty, note}]. A recipe product with qty 0 means none was used. A product not in the recipe is an extra.
     * A change bigger than the allowed percentage needs a reason, so odd usage is explained at the moment it happens.
     */
    public function record(Order $order, OrderItem $item, array $rows, Staff $by, bool $confirm): OrderItem
    {
        if (! in_array($order->status, ['open', 'held'], true)) {
            throw new ApiException('This sale is already '.$order->status.'.', 'ORDER_LOCKED', 409);
        }
        $limit = (float) setting('usage_variance_alert_percent', 20);

        return DB::transaction(function () use ($order, $item, $rows, $by, $confirm, $limit) {
            $item = OrderItem::where('order_id', $order->id)->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $existing = $item->usages()->get()->keyBy('product_id');
            $seen = [];
            foreach ($rows as $r) {
                $pid = (int) ($r['product_id'] ?? 0);
                $qty = round(max(0, (float) ($r['qty'] ?? 0)), 3);
                $note = isset($r['note']) ? mb_substr(trim((string) $r['note']), 0, 200) : null;
                $product = Product::where('active', true)->whereIn('kind', ['consumable', 'both'])->find($pid);
                if (! $product) {
                    throw new ApiException('That product cannot be recorded as used in a treatment.', 'USAGE_PRODUCT');
                }
                $seen[] = $pid;
                $u = $existing->get($pid);
                if ($u && ! $u->extra) {
                    if ($u->standard_qty > 0 && abs($qty - $u->standard_qty) * 100 / $u->standard_qty > $limit && ! $note && abs($qty - $u->actual_qty) > 0.0005) {
                        throw new ApiException('Say why '.$product->name.' differs from the usual '.rtrim(rtrim((string) $u->standard_qty, '0'), '.').' '.$product->unit.'.', 'USAGE_REASON');
                    }
                    $u->fill(['actual_qty' => $qty, 'note' => $note ?: $u->note, 'recorded_by' => $by->id])->save();
                } elseif ($u) {
                    $u->fill(['actual_qty' => $qty, 'note' => $note ?: $u->note, 'recorded_by' => $by->id])->save();
                } elseif ($qty > 0) {
                    OrderItemUsage::create([
                        'order_item_id' => $item->id, 'order_id' => $order->id, 'product_id' => $pid, 'service_id' => $item->service_id, 'staff_id' => $item->staff_id,
                        'standard_qty' => 0, 'actual_qty' => $qty, 'extra' => true, 'unit_cost_cents' => (int) $product->cost_cents, 'note' => $note, 'recorded_by' => $by->id,
                    ]);
                }
            }
            // an extra the therapist cleared is removed; a recipe row left out of the list keeps the standard amount
            $item->usages()->where('extra', true)->whereNotIn('product_id', $seen ?: [0])->delete();
            if ($confirm) {
                $item->usage_confirmed_at = now();
                $item->save();
            }
            AuditLogger::log('usage_recorded', $item, ['confirm' => $confirm], $by->id);

            return $item->fresh('usages.product');
        });
    }

    /** Lines that still need their products confirmed before the sale can be paid. */
    public function unconfirmed(Order $order): array
    {
        if (! setting('usage_confirm_required')) {
            return [];
        }

        return $order->items()->where('type', 'service')->whereNull('usage_confirmed_at')->whereHas('usages')->pluck('name')->all();
    }
}
