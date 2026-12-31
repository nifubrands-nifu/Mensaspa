<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceVariant;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;

/**
 * The ticket. Every change goes through here, takes the order's row lock, recalculates with TotalsService and bumps the revision.
 * The browser only ever renders what OrderPresenter returns.
 */
class OrderService
{
    public function __construct(
        private TotalsService $totals,
        private CommissionService $commission,
        private LoyaltyService $loyalty,
        private InventoryService $inventory,
        private ShiftService $shifts,
        private ApprovalService $approvals,
        private UsageService $usage,
    ) {}

    public function open(Staff $staff, array $opts = []): Order
    {
        $order = Order::create([
            'status' => 'open', 'staff_id' => $staff->id, 'customer_id' => $opts['customer_id'] ?? null,
            'assignee_id' => $opts['assignee_id'] ?? null, 'label' => $opts['label'] ?? null,
            'service_charge_on' => (bool) setting('service_charge_enabled'),
            'opened_at' => now(), 'source' => $opts['source'] ?? 'pos',
        ]);
        $order->number = 'S-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
        $order->save();
        AuditLogger::log('order_opened', $order, [], $staff->id);

        return $order;
    }

    public function fresh(int $id): Order
    {
        return Order::with(['items.staff', 'customer.tier', 'payments', 'assignee', 'cashier', 'appointment'])->findOrFail($id);
    }

    /** Run an edit under the row lock and recalculate. $fn receives the locked order. */
    public function edit(Order $order, \Closure $fn, bool $structural = true): Order
    {
        return DB::transaction(function () use ($order, $fn, $structural) {
            $o = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($o, $structural);
            $fn($o);
            $o->load('items', 'customer.tier');
            $this->totals->recalc($o);
            foreach ($o->items as $it) {
                $it->save();
            }
            $o->revision = (int) $o->revision + 1;
            $o->save();

            return $this->fresh($o->id);
        });
    }

    public function assertEditable(Order $o, bool $structural = true): void
    {
        if (! $o->isEditable()) {
            throw new ApiException('This sale is '.$o->status.' and cannot be changed.', 'ORDER_LOCKED', 409);
        }
        if (Payment::where('order_id', $o->id)->where('status', 'pending')->exists()) {
            throw new ApiException('A payment is waiting for the client. Wait for it or cancel it first.', 'PAYMENT_PENDING', 409);
        }
        if ($structural && (int) $o->paid_cents > 0) {
            throw new ApiException('Part of this bill is already paid. Finish it, or refund the payment to change it.', 'PARTLY_PAID', 409);
        }
    }

    public function addService(Order $order, Service $service, ?int $variantId, int $qty = 1, ?int $staffId = null): Order
    {
        if (! $service->active) {
            throw new ApiException($service->name.' is not on offer.', 'INACTIVE');
        }

        return $this->edit($order, function (Order $o) use ($service, $variantId, $qty, $staffId) {
            $variant = $variantId ? ServiceVariant::where('service_id', $service->id)->where('active', true)->find($variantId) : null;
            if ($variantId && ! $variant) {
                throw new ApiException('That option is not available.', 'VARIANT');
            }
            $staffId ??= $o->assignee_id;
            if ($staffId && ! $this->staffQualifiedForService((int) $staffId, $service)) {
                throw new ApiException('This therapist is not assigned or qualified to perform '.$service->name.'.', 'STAFF_SERVICE_MISMATCH', 422);
            }
            $price = $variant ? (int) $variant->price_cents : (int) $service->price_cents;
            if ($staffId && ! $variant) {
                $own = DB::table('staff_services')->where('staff_id', $staffId)->where('service_id', $service->id)->value('price_cents');
                if ($own !== null) {
                    $price = (int) $own;
                }
            }
            $line = $o->items()->create([
                'type' => 'service', 'service_id' => $service->id, 'variant_id' => $variant?->id, 'name' => $service->name,
                'variant_name' => $variant?->name, 'qty' => max(1, $qty), 'unit_price_cents' => $price, 'tax_exempt' => $service->tax_exempt,
                'staff_id' => $staffId, 'duration_min' => $variant ? $variant->duration_min : $service->duration_min,
            ]);
            $this->usage->seed($line);
        });
    }

    public function addProduct(Order $order, Product $product, int $qty = 1, ?int $staffId = null): Order
    {
        if (! $product->active) {
            throw new ApiException($product->name.' is not on sale.', 'INACTIVE');
        }

        return $this->edit($order, function (Order $o) use ($product, $qty, $staffId) {
            $qty = max(1, $qty);
            if ($product->track_stock && $product->stock_qty < $qty + (float) $o->items()->where('product_id', $product->id)->sum('qty')) {
                throw new ApiException('Only '.rtrim(rtrim((string) $product->stock_qty, '0'), '.').' of '.$product->name.' left in stock.', 'OUT_OF_STOCK');
            }
            $existing = $o->items()->where('product_id', $product->id)->whereNull('discount_type')->first();
            if ($existing) {
                $existing->qty = (int) $existing->qty + $qty;
                $existing->save();

                return;
            }
            $o->items()->create([
                'type' => 'product', 'product_id' => $product->id, 'name' => $product->name, 'qty' => $qty,
                'unit_price_cents' => (int) $product->price_cents, 'tax_exempt' => $product->tax_exempt, 'staff_id' => $staffId ?? $o->assignee_id,
            ]);
        });
    }

    public function updateItem(Order $order, int $itemId, array $c, Staff $by): Order
    {
        return $this->edit($order, function (Order $o) use ($itemId, $c, $by) {
            $it = $o->items()->whereKey($itemId)->firstOrFail();
            if (array_key_exists('qty', $c)) {
                $it->qty = max(1, (int) $c['qty']);
                if ($it->type === 'product' && $it->product_id) {
                    $p = Product::find($it->product_id);
                    if ($p && $p->track_stock && $p->stock_qty < $it->qty) {
                        throw new ApiException('Only '.rtrim(rtrim((string) $p->stock_qty, '0'), '.').' of '.$p->name.' left in stock.', 'OUT_OF_STOCK');
                    }
                }
            }
            if (array_key_exists('staff_id', $c)) {
                $newStaffId = $c['staff_id'] ?: null;
                if ($it->type === 'service' && $newStaffId && $it->service_id && ! $this->staffQualifiedForService((int) $newStaffId, Service::findOrFail($it->service_id))) {
                    throw new ApiException('This therapist is not assigned or qualified to perform this service.', 'STAFF_SERVICE_MISMATCH', 422);
                }
                $it->staff_id = $newStaffId;
            }
            if (array_key_exists('note', $c)) {
                $it->note = $c['note'] ? mb_substr((string) $c['note'], 0, 250) : null;
            }
            if (array_key_exists('discount_type', $c)) {
                if ($c['discount_type']) {
                    $pct = ApprovalService::percentOf($c['discount_type'], (float) ($c['discount_value'] ?? 0), (int) $it->unit_price_cents * (int) $it->qty);
                    $this->approvals->check($by, 'pos.discount', $this->approvals->discountOk($by, $pct), 'A discount of '.round($pct, 1).'% on '.$it->name);
                }
                $it->discount_type = $c['discount_type'] ?: null;
                $it->discount_value = $c['discount_type'] ? (float) ($c['discount_value'] ?? 0) : null;
            }
            if (array_key_exists('unit_price_cents', $c) && (int) $c['unit_price_cents'] !== (int) $it->unit_price_cents) {
                $this->approvals->check($by, 'pos.price_override', $this->approvals->priceOk($by, (int) $c['unit_price_cents'] - (int) $it->unit_price_cents), 'Changing the price of '.$it->name);
                AuditLogger::log('price_override', $it, ['from' => $it->unit_price_cents, 'to' => (int) $c['unit_price_cents']], $by->id);
                $it->unit_price_cents = max(0, (int) $c['unit_price_cents']);
            }
            $it->save();
            $this->usage->resync($it);
        });
    }

    public function removeItem(Order $order, int $itemId, Staff $by): Order
    {
        return $this->edit($order, function (Order $o) use ($itemId, $by) {
            $it = $o->items()->whereKey($itemId)->firstOrFail();
            AuditLogger::log('item_removed', $o, ['name' => $it->name, 'qty' => $it->qty], $by->id);
            $it->delete();
        });
    }

    public function setCustomer(Order $order, ?Customer $c): Order
    {
        return $this->edit($order, function (Order $o) use ($c) {
            $o->customer_id = $c?->id;
        }, false);
    }

    public function setAssignee(Order $order, ?int $staffId, bool $applyToLines = false): Order
    {
        return $this->edit($order, function (Order $o) use ($staffId, $applyToLines) {
            $o->assignee_id = $staffId;
            if ($staffId) {
                foreach ($o->items()->where('type', 'service')->get() as $line) {
                    if ($line->service_id && ! $this->staffQualifiedForService((int) $staffId, Service::findOrFail($line->service_id))) {
                        if ($applyToLines || ! $line->staff_id) throw new ApiException('The selected therapist is not qualified for '.$line->name.'.', 'STAFF_SERVICE_MISMATCH', 422);
                    }
                }
            }
            if ($applyToLines) {
                $o->items()->update(['staff_id' => $staffId]);
            } else {
                $o->items()->whereNull('staff_id')->update(['staff_id' => $staffId]);
            }
        });
    }

    public function setDiscount(Order $order, ?string $type, ?float $value, ?string $reason, Staff $by): Order
    {
        if ($type === 'percent' && ($value ?? 0) > 100) {
            throw new ApiException('A discount cannot be above 100%.', 'DISCOUNT');
        }
        if ($type) {
            $o = $this->fresh($order->id);
            $pct = ApprovalService::percentOf($type, (float) ($value ?? 0), max(0, (int) $o->subtotal_cents - (int) $o->discount_cents + (int) $o->tier_discount_cents));
            $this->approvals->check($by, 'pos.discount', $this->approvals->discountOk($by, $pct), 'A discount of '.round($pct, 1).'% on the whole ticket');
        }

        return $this->edit($order, function (Order $o) use ($type, $value, $reason, $by) {
            $o->discount_type = $type ?: null;
            $o->discount_value = $type ? $value : null;
            $o->discount_reason = $type ? $reason : null;
            AuditLogger::log($type ? 'order_discount' : 'order_discount_removed', $o, ['type' => $type, 'value' => $value, 'reason' => $reason], $by->id);
        });
    }

    public function setServiceCharge(Order $order, bool $on): Order
    {
        return $this->edit($order, fn (Order $o) => $o->service_charge_on = $on);
    }

    public function setTip(Order $order, int $cents, ?int $staffId): Order
    {
        return $this->edit($order, function (Order $o) use ($cents, $staffId) {
            $o->tip_cents = max(0, $cents);
            $o->tip_staff_id = $cents > 0 ? $staffId : null;
        }, false);
    }

    public function setNotes(Order $order, ?string $notes, ?string $label): Order
    {
        return $this->edit($order, function (Order $o) use ($notes, $label) {
            $o->notes = $notes;
            $o->label = $label ?: $o->label;
        }, false);
    }

    public function hold(Order $order): Order
    {
        return $this->edit($order, fn (Order $o) => $o->status = 'held', false);
    }

    public function resume(Order $order): Order
    {
        return $this->edit($order, fn (Order $o) => $o->status = 'open', false);
    }

    /** Throw away an unpaid ticket. A paid one goes through RefundService. */
    public function void(Order $order, string $reason, Staff $by): Order
    {
        return DB::transaction(function () use ($order, $reason, $by) {
            $o = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($o->status === 'void') {
                return $this->fresh($o->id);
            }
            if ($o->status === 'paid') {
                throw new ApiException('This sale is paid. Refund it instead of voiding.', 'ORDER_PAID', 409);
            }
            if (Payment::where('order_id', $o->id)->whereIn('status', ['pending', 'succeeded'])->exists()) {
                throw new ApiException('There are payments on this ticket. Refund or cancel them first.', 'HAS_PAYMENTS', 409);
            }
            $o->status = 'void';
            $o->voided_by = $by->id;
            $o->void_reason = $reason;
            $o->closed_at = now();
            $o->save();
            if ($o->appointment_id) {
                Appointment::whereKey($o->appointment_id)->whereIn('status', ['checked_in', 'in_service'])->update(['status' => 'confirmed', 'order_id' => null]);
            }
            AuditLogger::log('order_voided', $o, ['reason' => $reason], $by->id);

            return $this->fresh($o->id);
        });
    }

    /** Bring a booked guest to the till: the ticket gets the booked services, the booked therapists and any deposit already paid. */
    public function fromAppointment(Appointment $a, Staff $by): Order
    {
        if ($a->order_id && ($existing = Order::find($a->order_id)) && in_array($existing->status, ['open', 'held'], true)) {
            return $this->fresh($existing->id);
        }
        if (! in_array($a->status, ['pending', 'booked', 'confirmed', 'checked_in', 'in_service'], true)) {
            throw new ApiException('This booking is '.$a->status.'.', 'APPT_STATE');
        }

        return DB::transaction(function () use ($a, $by) {
            $a = Appointment::with('items.service')->lockForUpdate()->findOrFail($a->id);
            $order = $this->open($by, ['customer_id' => $a->customer_id, 'label' => $a->customer_name, 'source' => 'appointment']);
            $order->appointment_id = $a->id;
            $first = $a->items->first();
            $order->assignee_id = $first?->staff_id;
            $order->save();
            foreach ($a->items as $ai) {
                $svc = $ai->service;
                $line = $order->items()->create([
                    'type' => 'service', 'service_id' => $ai->service_id, 'variant_id' => $ai->variant_id, 'appointment_item_id' => $ai->id,
                    'name' => $ai->name, 'qty' => 1, 'unit_price_cents' => (int) $ai->price_cents, 'tax_exempt' => (bool) $svc?->tax_exempt,
                    'staff_id' => $ai->staff_id, 'duration_min' => $ai->duration_min,
                ]);
                $this->usage->seed($line);
            }
            Payment::where('appointment_id', $a->id)->where('kind', 'deposit')->whereNull('order_id')->update(['order_id' => $order->id]);
            $a->update(['status' => 'checked_in', 'order_id' => $order->id]);
            $order->load('items', 'customer.tier');
            $this->totals->recalc($order);
            foreach ($order->items as $it) {
                $it->save();
            }
            $order->paid_cents = (int) Payment::where('order_id', $order->id)->where('status', 'succeeded')->sum('amount_cents');
            $order->save();
            AuditLogger::log('appointment_checked_in', $a, ['order' => $order->number], $by->id);

            return $this->fresh($order->id);
        });
    }

    /** After any payment change: refresh what is paid, and close the sale when it is covered. */
    public function afterPayment(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $o = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $o->paid_cents = (int) Payment::where('order_id', $o->id)->where('status', 'succeeded')->sum('amount_cents');
            $o->save();
            $pending = Payment::where('order_id', $o->id)->where('status', 'pending')->exists();
            if ($o->status !== 'paid' && $o->status !== 'void' && ! $pending && $o->paid_cents >= $o->payableCents() && $o->payableCents() >= 0 && ($o->payableCents() > 0 || $o->items()->exists())) {
                $this->finalize($o);
            }

            return $this->fresh($o->id);
        });
    }

    public function finalize(Order $o): void
    {
        $o->status = 'paid';
        $o->closed_at = now();
        $o->save();
        $o->load('items', 'customer.tier', 'payments');
        $this->commission->accrue($o);
        $this->inventory->consumeForOrder($o);
        $this->loyalty->settleOrder($o);
        if ($o->appointment_id) {
            Appointment::whereKey($o->appointment_id)->update(['status' => 'completed']);
        }
        AuditLogger::log('order_paid', $o, ['total' => $o->total_cents, 'tip' => $o->tip_cents], $o->staff_id);
        try {
            app(\App\Services\Etims\EtimsService::class)->enqueue($o);   // a tax-system problem must never stop a sale
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Close a ticket with nothing to pay (a free or fully discounted visit). */
    public function closeFree(Order $order, Staff $by): Order
    {
        $o = $this->fresh($order->id);
        if ($o->payableCents() > 0) {
            throw new ApiException('There is still an amount to pay.', 'DUE');
        }
        if (! $o->items->count()) {
            throw new ApiException('Add something to the ticket first.', 'EMPTY');
        }

        return $this->afterPayment($o);
    }
    private function staffQualifiedForService(int $staffId, Service $service): bool
    {
        if (! \App\Models\Staff::therapists()->whereKey($staffId)->exists()) return false;
        return ! $service->staff()->exists() || $service->staff()->where('staff.id', $staffId)->exists();
    }
}
