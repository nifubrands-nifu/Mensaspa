<?php

namespace App\Services;

use App\Models\Commission;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Service;
use App\Models\Staff;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/**
 * Commission per staff per service.
 *
 * Rate for a service line, first match wins:
 *   1. the person's own rate for that service (staff_services override)
 *   2. the service's rate
 *   3. the person's default service rate (staff.service_commission_rate)
 *   4. the business default (settings)
 * Product lines use the product rate, then the person's product rate, then the business default.
 * Rates are a percent of the line's net (after discounts, before tax) or a fixed amount per unit.
 */
class CommissionService
{
    public function __construct(private TotalsService $totals) {}

    /** @return array{0:string,1:float} [type, value] */
    public function rateFor(Staff $staff, OrderItem $item): array
    {
        if ($item->type === 'service' && $item->service_id) {
            $pivot = $staff->services()->where('services.id', $item->service_id)->first()?->pivot;
            if ($pivot && $pivot->commission_type && $pivot->commission_value !== null) {
                return [$pivot->commission_type, (float) $pivot->commission_value];
            }
            $svc = Service::withTrashed()->find($item->service_id);
            if ($svc && $svc->commission_type && $svc->commission_value !== null) {
                return [$svc->commission_type, (float) $svc->commission_value];
            }
            if ($staff->service_commission_rate !== null) {
                return ['percent', (float) $staff->service_commission_rate];
            }

            return ['percent', (float) setting('commission_default_service_rate')];
        }

        $prod = $item->product_id ? Product::withTrashed()->find($item->product_id) : null;
        if ($prod && $prod->commission_type && $prod->commission_value !== null) {
            return [$prod->commission_type, (float) $prod->commission_value];
        }
        if ($staff->product_commission_rate !== null) {
            return ['percent', (float) $staff->product_commission_rate];
        }

        return ['percent', (float) setting('commission_default_product_rate')];
    }

    /** Write the commission, tip and service-charge shares for a paid order. Safe to call twice. */
    public function accrue(Order $order): void
    {
        if (Commission::where('order_id', $order->id)->whereNull('reverses_id')->exists()) {
            return;
        }
        $order->loadMissing('items');
        $nets = $this->totals->lineNets($order);
        $taxOn = (bool) setting('tax_enabled');
        $inclusive = (bool) setting('tax_inclusive');
        $taxRate = (float) setting('tax_rate');
        $basis = (string) setting('commission_basis', 'net');
        $when = $order->closed_at ?? now();

        DB::transaction(function () use ($order, $nets, $taxOn, $inclusive, $taxRate, $basis, $when) {
            $weights = []; // staff_id => net value of the lines they served (for tip and service charge shares)
            foreach ($order->items as $it) {
                if ($it->type === 'service' && $it->staff_id && $it->service_id) {
                    $service = Service::withTrashed()->find($it->service_id);
                    $assigned = $service && $service->staff()->exists();
                    if ($assigned && ! $service->staff()->where('staff.id', $it->staff_id)->exists()) {
                        throw new \App\Exceptions\ApiException('Commission cannot be accrued: assigned therapist is not qualified for '.$it->name.'.', 'STAFF_SERVICE_MISMATCH', 422);
                    }
                }
                if (! $it->staff_id) {
                    continue;
                }
                $staff = Staff::withTrashed()->find($it->staff_id);
                if (! $staff) {
                    continue;
                }
                $net = $nets[$it->id] ?? (int) $it->line_cents;
                if ($basis === 'gross') {
                    $base = (int) $it->unit_price_cents * (int) $it->qty;
                } else {
                    $base = $net;
                    if ($taxOn && $inclusive && $taxRate > 0 && ! $it->tax_exempt) {
                        $base = (int) round($net / (1 + $taxRate / 100), 0, PHP_ROUND_HALF_UP);   // commission on the price without tax
                    }
                }
                [$type, $value] = $this->rateFor($staff, $it);
                $amount = $type === 'fixed' ? Money::toCents($value) * (int) $it->qty : Money::pct($base, $value);
                $earnsCommission = in_array($staff->pay_type, ['commission', 'salary_commission'], true);   // salaried and hourly staff are paid by payroll, not per sale
                if ($earnsCommission && $amount !== 0) {
                    Commission::create([
                        'staff_id' => $staff->id, 'order_id' => $order->id, 'order_item_id' => $it->id,
                        'kind' => $it->type === 'service' ? 'service' : 'product', 'base_cents' => $base,
                        'rate_type' => $type, 'rate_value' => $value, 'amount_cents' => $amount, 'status' => 'pending',
                        'earned_at' => $when,
                    ]);
                }
                if ($it->type === 'service') {
                    $weights[$staff->id] = ($weights[$staff->id] ?? 0) + $net;
                }
            }

            if (! $weights) {   // product-only sale: share among whoever sold
                foreach ($order->items as $it) {
                    if ($it->staff_id) {
                        $weights[$it->staff_id] = ($weights[$it->staff_id] ?? 0) + ($nets[$it->id] ?? 0);
                    }
                }
            }

            // Tip
            if ((int) $order->tip_cents > 0 && setting('tips_to', 'performers') === 'performers') {
                if ($order->tip_staff_id) {
                    $this->share($order, [$order->tip_staff_id => 1], (int) $order->tip_cents, 'tip', $when);
                } elseif ($weights) {
                    $this->share($order, $weights, (int) $order->tip_cents, 'tip', $when);
                }
            }

            // Service charge
            $scShare = (float) setting('service_charge_staff_share', 100);
            if ((int) $order->service_charge_cents > 0 && $scShare > 0 && $weights) {
                $pool = Money::pct((int) $order->service_charge_cents, min(100.0, $scShare));
                $this->share($order, $weights, $pool, 'service_charge', $when, 'share', $scShare);
            }
        });
    }

    private function share(Order $order, array $weights, int $amount, string $kind, $when, string $rateType = 'share', ?float $rateValue = null): void
    {
        $ids = array_keys($weights);
        $parts = $this->totals->allocate($amount, array_values($weights));
        foreach ($ids as $i => $staffId) {
            if (($parts[$i] ?? 0) === 0) {
                continue;
            }
            Commission::create([
                'staff_id' => $staffId, 'order_id' => $order->id, 'kind' => $kind, 'base_cents' => $amount,
                'rate_type' => $rateType, 'rate_value' => $rateValue, 'amount_cents' => $parts[$i], 'status' => 'pending', 'earned_at' => $when,
            ]);
        }
    }

    /**
     * After a refund: write negative rows so staff earnings follow the money.
     * $ratio is refunded / paid for the whole order (0..1); rows already reversed are topped up, never double counted.
     */
    public function reverse(Order $order, float $ratio): void
    {
        $ratio = max(0.0, min(1.0, $ratio));
        DB::transaction(function () use ($order, $ratio) {
            $rows = Commission::where('order_id', $order->id)->whereNull('reverses_id')->where('amount_cents', '>', 0)->get();
            foreach ($rows as $row) {
                $target = (int) round($row->amount_cents * $ratio);
                $done = -1 * (int) Commission::where('reverses_id', $row->id)->sum('amount_cents');
                $delta = $target - $done;
                if ($delta > 0) {
                    Commission::create([
                        'staff_id' => $row->staff_id, 'order_id' => $order->id, 'order_item_id' => $row->order_item_id, 'kind' => $row->kind,
                        'base_cents' => 0, 'rate_type' => $row->rate_type, 'rate_value' => $row->rate_value, 'amount_cents' => -$delta,
                        'status' => 'pending', 'reverses_id' => $row->id, 'note' => 'Refund', 'earned_at' => now(),
                    ]);
                }
            }
        });
    }
}
