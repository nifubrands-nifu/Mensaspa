<?php

namespace App\Services;

use App\Models\Order;

class OrderPresenter
{
    public static function make(Order $o): array
    {
        $o->loadMissing('items.service', 'items.staff', 'items.usages.product', 'items.session.room', 'customer.tier', 'payments', 'assignee', 'appointment');

        return [
            'id' => $o->id,
            'number' => $o->number,
            'status' => $o->status,
            'revision' => (int) $o->revision,
            'label' => $o->label,
            'notes' => $o->notes,
            'opened_at' => $o->opened_at?->toIso8601String(),
            'opened_human' => $o->opened_at?->format('H:i'),
            'customer' => $o->customer?->toLite(),
            'assignee' => $o->assignee ? ['id' => $o->assignee->id, 'name' => $o->assignee->name, 'color' => $o->assignee->color] : null,
            'appointment' => $o->appointment ? ['id' => $o->appointment->id, 'ref' => $o->appointment->ref, 'deposit_paid_cents' => (int) $o->appointment->deposit_paid_cents] : null,
            'items' => $o->items->map(fn ($i) => [
                'id' => $i->id, 'type' => $i->type, 'service_id' => $i->service_id, 'product_id' => $i->product_id, 'name' => $i->name, 'variant' => $i->variant_name, 'qty' => (int) $i->qty,
                'unit_price_cents' => (int) $i->unit_price_cents, 'discount_type' => $i->discount_type, 'discount_value' => $i->discount_value,
                'discount_cents' => (int) $i->discount_cents, 'line_cents' => (int) $i->line_cents, 'note' => $i->note,
                'session' => $i->session?->toLite(), 'timed' => $i->type === 'service' && (bool) ($i->service?->is_timed ?? true), 'usage_confirmed' => (bool) $i->usage_confirmed_at, 'usage' => $i->usages->map(fn ($u) => ['id' => $u->id, 'product_id' => $u->product_id, 'name' => $u->product?->name, 'unit' => $u->product?->unit, 'standard' => (float) $u->standard_qty, 'actual' => (float) $u->actual_qty, 'extra' => (bool) $u->extra, 'note' => $u->note])->values(),
                'staff_id' => $i->staff_id, 'staff_name' => $i->staff?->name, 'staff_color' => $i->staff?->color, 'duration_min' => $i->duration_min,
            ])->values(),
            'totals' => [
                'subtotal_cents' => (int) $o->subtotal_cents,
                'discount_cents' => (int) $o->discount_cents,
                'tier_discount_cents' => (int) $o->tier_discount_cents,
                'order_discount_type' => $o->discount_type,
                'order_discount_value' => $o->discount_value,
                'order_discount_reason' => $o->discount_reason,
                'service_charge_on' => (bool) $o->service_charge_on,
                'service_charge_enabled' => (bool) setting('service_charge_enabled'),
                'service_charge_cents' => (int) $o->service_charge_cents,
                'tax_cents' => (int) $o->tax_cents,
                'tax_label' => (string) setting('tax_label', 'VAT'),
                'tax_inclusive' => (bool) setting('tax_inclusive'),
                'rounding_cents' => (int) $o->rounding_cents,
                'total_cents' => (int) $o->total_cents,
                'tip_cents' => (int) $o->tip_cents,
                'tip_staff_id' => $o->tip_staff_id,
                'payable_cents' => $o->payableCents(),
                'paid_cents' => (int) $o->paid_cents,
                'due_cents' => $o->dueCents(),
            ],
            'payments' => $o->payments->sortBy('id')->map(fn ($p) => $p->toLite() + ['phone' => $p->phone, 'created' => $p->created_at?->format('H:i')])->values(),
            'has_pending_payment' => $o->payments->where('status', 'pending')->isNotEmpty(),
            'points_earned' => (int) $o->points_earned,
        ];
    }
}
