<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Customer;
use App\Models\LoyaltyTier;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Points programme: earn on paid spend, redeem as a payment method, tiers by lifetime spend with an earn multiplier and a standing discount.
 * Every change is a row in loyalty_transactions, so a balance can always be explained.
 */
class LoyaltyService
{
    public function enabled(): bool
    {
        return (bool) setting('loyalty_enabled');
    }

    public function pointValueCents(): int
    {
        return max(1, (int) setting('loyalty_redeem_value', 100));
    }

    public function record(Customer $c, string $type, int $points, ?Order $order = null, ?string $note = null, ?int $staffId = null): LoyaltyTransaction
    {
        return DB::transaction(function () use ($c, $type, $points, $order, $note, $staffId) {
            $c = Customer::whereKey($c->id)->lockForUpdate()->first();
            $c->points_balance = (int) $c->points_balance + $points;
            $c->save();

            return LoyaltyTransaction::create([
                'customer_id' => $c->id, 'order_id' => $order?->id, 'type' => $type, 'points' => $points,
                'balance_after' => $c->points_balance, 'note' => $note, 'staff_id' => $staffId ?? auth()->id(),
            ]);
        });
    }

    public function recalcTier(Customer $c): void
    {
        $tier = LoyaltyTier::where('active', true)->where('min_lifetime_spend_cents', '<=', (int) $c->lifetime_spend_cents)
            ->orderByDesc('min_lifetime_spend_cents')->first();
        if (($tier?->id) !== $c->loyalty_tier_id) {
            $c->loyalty_tier_id = $tier?->id;
            $c->save();
        }
    }

    /** Points a paid order earns. The loyalty-paid part of the bill earns nothing unless the business says so. */
    public function pointsFor(Order $order, ?Customer $c = null): int
    {
        $c ??= $order->customer;
        if (! $c || ! $this->enabled()) {
            return 0;
        }
        $eligible = (int) $order->total_cents;
        if (! setting('loyalty_earn_on_redeemed')) {
            $eligible -= (int) $order->payments()->where('provider', 'loyalty')->where('status', 'succeeded')->sum('amount_cents');
        }
        $per = max(1, (int) setting('loyalty_earn_per', 10000));
        $base = intdiv(max(0, $eligible), $per) * (int) setting('loyalty_earn_points', 1);
        $mult = (float) ($c->tier?->earn_multiplier ?? 1);

        return (int) floor($base * max(1.0, $mult));
    }

    /** Called once when an order is fully paid. */
    public function settleOrder(Order $order): void
    {
        $c = $order->customer;
        if (! $c) {
            return;
        }
        $this->ensureWallet($c);
        if (LoyaltyTransaction::where('order_id', $order->id)->where('type', 'earn')->exists()) {
            return;
        }
        DB::transaction(function () use ($order, $c) {
            $points = $this->pointsFor($order, $c);
            if ($points > 0) {
                $this->record($c, 'earn', $points, $order, 'Order '.$order->number);
                $order->points_earned = $points;
                $order->save();
            }
            $c->refresh();
            $c->lifetime_spend_cents = (int) $c->lifetime_spend_cents + (int) $order->total_cents;
            $c->visits = (int) $c->visits + 1;
            $c->last_visit_at = now();
            $c->save();
            $this->recalcTier($c);
        });
    }

    /** Redeem points as a payment: returns the value in cents. Throws when the guest cannot. */
    public function redeem(Customer $c, int $points, Order $order): int
    {
        if (! $this->enabled()) {
            throw new ApiException('The loyalty programme is switched off.', 'LOYALTY_OFF');
        }
        $min = (int) setting('loyalty_min_redeem', 0);
        if ($points < max(1, $min)) {
            throw new ApiException('The smallest redemption is '.max(1, $min).' points.', 'LOYALTY_MIN');
        }
        if ($points > (int) $c->points_balance) {
            throw new ApiException('The guest has only '.(int) $c->points_balance.' points.', 'LOYALTY_BALANCE');
        }
        $this->record($c, 'redeem', -$points, $order, 'Redeemed on '.$order->number);
        $order->points_redeemed = (int) $order->points_redeemed + $points;
        $order->save();

        return $points * $this->pointValueCents();
    }

    /** Give points back (a loyalty payment was refunded or failed). */
    public function giveBack(Customer $c, int $points, Order $order, string $note): void
    {
        if ($points <= 0) {
            return;
        }
        $this->record($c, 'adjust', $points, $order, $note);
        $order->points_redeemed = max(0, (int) $order->points_redeemed - $points);
        $order->save();
    }

    /** A refund takes back the points that part of the sale earned. */
    public function reverseEarned(Order $order, float $ratio): void
    {
        $c = $order->customer;
        if (! $c || $order->points_earned <= 0) {
            return;
        }
        $already = -1 * (int) LoyaltyTransaction::where('order_id', $order->id)->where('type', 'reverse')->sum('points');
        $target = (int) round($order->points_earned * max(0.0, min(1.0, $ratio)));
        $delta = $target - $already;
        if ($delta > 0) {
            $this->record($c, 'reverse', -$delta, $order, 'Refund on '.$order->number);
        }
    }

    public function ensureWallet(Customer $c): void
    {
        $c->refresh();
        if (! $this->enabled() && ! $c->loyalty_enrolled_at) {
            return;
        }
        if ($c->wallet_token) {
            return;
        }
        $token = bin2hex(random_bytes(32));
        $phone = app(\App\Services\Comms\CommsService::class)->contact($c->phone);
        $owned = $phone ? Customer::where('wallet_phone', $phone)->where('id', '!=', $c->id)->exists() : false;
        $c->forceFill([
            'loyalty_enrolled_at' => $c->loyalty_enrolled_at ?: now(),
            'wallet_token' => $token,
            'wallet_token_hash' => hash('sha256', $token),
            'wallet_phone' => $owned ? null : $phone,
        ])->save();

        if ($phone && ! $owned) {
            $url = url('/wallet/'.$token);
            \App\Models\MessageTemplate::firstOrCreate(
                ['event' => 'wallet_invitation', 'audience' => 'customer'],
                ['name' => 'Customer wallet invitation', 'sms_body' => 'Welcome to '.setting('business_name', 'MensaSpa').'. Your customer wallet is ready: {wallet_link}', 'whatsapp_body' => 'Welcome to '.setting('business_name', 'MensaSpa').'. Your personal wallet: {wallet_link}', 'channels' => ['whatsapp', 'sms'], 'active' => true, 'is_marketing' => false]
            );
            app(\App\Services\Comms\CommsService::class)->toCustomer('wallet_invitation', $c, ['wallet_link' => $url]);
        }
    }

    public function signupBonus(Customer $c): void
    {
        $this->ensureWallet($c);
        $b = (int) setting('loyalty_signup_bonus', 0);
        if ($this->enabled() && $b > 0 && ! \App\Models\LoyaltyTransaction::where('customer_id', $c->id)->where('type', 'bonus')->where('note', 'Welcome bonus')->exists()) {
            $this->record($c, 'bonus', $b, null, 'Welcome bonus');
        }
    }

    /** Run daily: birthday points, once per year. */
    public function birthdayBonuses(): int
    {
        $b = (int) setting('loyalty_birthday_bonus', 0);
        if (! $this->enabled() || $b <= 0) {
            return 0;
        }
        $n = 0;
        $today = now();
        Customer::whereNotNull('birthday')->whereMonth('birthday', $today->month)->whereDay('birthday', $today->day)->each(function (Customer $c) use ($b, $today, &$n) {
            $done = LoyaltyTransaction::where('customer_id', $c->id)->where('type', 'bonus')->where('note', 'Birthday '.$today->year)->exists();
            if (! $done) {
                $this->record($c, 'bonus', $b, null, 'Birthday '.$today->year, null);
                app(\App\Services\Comms\CommsService::class)->toCustomer('birthday', $c->fresh('tier'), ['points' => (string) $b, 'link' => url('/book')]);
                $n++;
            }
        });

        return $n;
    }

    public static function newCardNumber(): string
    {
        do {
            $n = 'MS'.random_int(10000000, 99999999);
        } while (Customer::withTrashed()->where('card_number', $n)->exists());

        return $n;
    }
}
