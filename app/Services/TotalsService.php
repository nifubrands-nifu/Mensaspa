<?php

namespace App\Services;

use App\Models\Order;
use App\Support\Money;

/**
 * The only place money is computed. Integer cents, half-up rounding.
 *
 * Order of work: lines -> line discounts -> order discount (spread over lines) -> loyalty tier discount ->
 * service charge (on the discounted amount) -> tax -> rounding. A tip is separate and never taxed.
 */
class TotalsService
{
    public function recalc(Order $order): Order
    {
        $order->loadMissing('items', 'customer.tier');
        $taxOn = (bool) setting('tax_enabled');
        $rate = (float) setting('tax_rate');
        $inclusive = (bool) setting('tax_inclusive');
        $scOn = (bool) setting('service_charge_enabled') && $order->service_charge_on;
        $scRate = (float) setting('service_charge_rate');
        $scBase = (string) setting('service_charge_on', 'services');

        $subtotal = 0;
        $lineDiscounts = 0;
        foreach ($order->items as $it) {
            $gross = (int) $it->unit_price_cents * (int) $it->qty;
            $disc = $this->discountOf($gross, $it->discount_type, $it->discount_value);
            $it->discount_cents = $disc;
            $it->line_cents = $gross - $disc;
            $subtotal += $gross;
            $lineDiscounts += $disc;
        }

        $afterLines = $subtotal - $lineDiscounts;
        $orderDisc = $this->discountOf($afterLines, $order->discount_type, $order->discount_value);
        $afterOrder = $afterLines - $orderDisc;

        $tierDisc = 0;
        $tierPct = (float) ($order->customer?->tier?->discount_percent ?? 0);
        if ($tierPct > 0 && setting('loyalty_enabled')) {
            $tierDisc = Money::pct($afterOrder, $tierPct);
        }
        $net = $afterOrder - $tierDisc;

        // Spread the order-level discounts over the lines in proportion, so per-line net (tax, commission) stays honest.
        $extra = $orderDisc + $tierDisc;
        $weights = $order->items->map(fn ($i) => max(0, (int) $i->line_cents))->all();
        $shares = $this->allocate($extra, $weights);
        $netByLine = [];
        foreach ($order->items->values() as $idx => $it) {
            $netByLine[$it->id] = max(0, (int) $it->line_cents - ($shares[$idx] ?? 0));
        }

        // Service charge base
        $scBaseCents = 0;
        foreach ($order->items as $it) {
            if ($scBase === 'all' || $it->type === 'service') {
                $scBaseCents += $netByLine[$it->id];
            }
        }
        $serviceCharge = $scOn ? Money::pct($scBaseCents, $scRate) : 0;

        // Tax. Inclusive prices: tax is a part of the line. Exclusive: tax is added on top.
        $taxable = 0;
        foreach ($order->items as $it) {
            if (! $it->tax_exempt) {
                $taxable += $netByLine[$it->id];
            }
        }
        if ($taxOn && $serviceCharge > 0 && setting('service_charge_taxable', true)) {
            $taxable += $serviceCharge;   // VAT applies to a service charge
        }
        $tax = 0;
        if ($taxOn && $rate > 0) {
            if ($inclusive) {
                $tax = (int) round($taxable - $taxable / (1 + $rate / 100), 0, PHP_ROUND_HALF_UP);
            } else {
                $tax = Money::pct($taxable, $rate);
            }
        }

        $total = $net + $serviceCharge + ($inclusive ? 0 : $tax);

        $rounding = 0;
        if (setting('round_to_whole') && $total > 0) {
            // in the guest's favour: round down to the whole currency unit
            $whole = (int) (floor($total / 100) * 100);
            $rounding = $whole - $total;
            $total = $whole;
        }

        $order->subtotal_cents = $subtotal;
        $order->discount_cents = $lineDiscounts + $orderDisc + $tierDisc;
        $order->tier_discount_cents = $tierDisc;
        $order->service_charge_cents = $serviceCharge;
        $order->tax_cents = $tax;
        $order->rounding_cents = $rounding;
        $order->total_cents = max(0, $total);

        return $order;
    }

    /** Per-line net after every discount: used by commission and reports. Same arithmetic as recalc(). */
    public function lineNets(Order $order): array
    {
        $order->loadMissing('items', 'customer.tier');
        $afterLines = 0;
        foreach ($order->items as $it) {
            $afterLines += (int) $it->line_cents;
        }
        $orderDisc = $this->discountOf($afterLines, $order->discount_type, $order->discount_value);
        $extra = $orderDisc + (int) $order->tier_discount_cents;
        $shares = $this->allocate($extra, $order->items->map(fn ($i) => max(0, (int) $i->line_cents))->all());
        $nets = [];
        foreach ($order->items->values() as $idx => $it) {
            $nets[$it->id] = max(0, (int) $it->line_cents - ($shares[$idx] ?? 0));
        }

        return $nets;
    }

    public function discountOf(int $base, ?string $type, mixed $value): int
    {
        if (! $type || $value === null || (float) $value <= 0 || $base <= 0) {
            return 0;
        }
        $d = $type === 'percent' ? Money::pct($base, min(100.0, (float) $value)) : Money::toCents($value);

        return min($base, max(0, $d));
    }

    /** Split $amount over weights so the parts add up to the amount exactly (the last non-zero weight takes the remainder). */
    public function allocate(int $amount, array $weights): array
    {
        $n = count($weights);
        $out = array_fill(0, $n, 0);
        $sum = array_sum($weights);
        if ($amount <= 0 || $sum <= 0) {
            return $out;
        }
        $given = 0;
        $last = null;
        foreach ($weights as $i => $w) {
            if ($w > 0) {
                $last = $i;
            }
        }
        foreach ($weights as $i => $w) {
            if ($w <= 0) {
                continue;
            }
            if ($i === $last) {
                $out[$i] = $amount - $given;
            } else {
                $out[$i] = (int) floor($amount * $w / $sum);
                $given += $out[$i];
            }
        }

        return $out;
    }
}
