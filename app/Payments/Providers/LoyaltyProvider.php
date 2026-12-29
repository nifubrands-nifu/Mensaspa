<?php

namespace App\Payments\Providers;

use App\Exceptions\ApiException;
use App\Payments\AbstractProvider;
use App\Payments\PaymentRequest;
use App\Payments\PaymentResult;
use App\Services\LoyaltyService;

/** Pay (part of) a bill with loyalty points. The guest must be on the order. */
class LoyaltyProvider extends AbstractProvider
{
    public static function code(): string
    {
        return 'loyalty';
    }

    public static function label(): string
    {
        return 'Loyalty points';
    }

    public static function tender(): array
    {
        return [
            'method' => 'loyalty', 'async' => false, 'builtin' => true, 'icon' => 'star', 'needs_customer' => true,
            'fields' => [['key' => 'points', 'label' => 'Points to use', 'type' => 'number', 'required' => true]],
        ];
    }

    public function charge(PaymentRequest $request): PaymentResult
    {
        $c = $request->customer;
        if (! $c || ! $request->order) {
            return PaymentResult::failed('Add the guest to the ticket first.');
        }
        $loyalty = app(LoyaltyService::class);
        $value = $loyalty->pointValueCents();
        $points = (int) $request->field('points', 0);
        $due = (int) ($request->dueCents ?? $request->amountCents);
        $points = min($points, (int) ceil($due / $value));   // never take more points than the bill needs
        try {
            $cents = $loyalty->redeem($c, $points, $request->order);
        } catch (ApiException $e) {
            return PaymentResult::failed($e->getMessage());
        }
        $applied = min($cents, $due);

        return PaymentResult::succeeded($request->merchantRef, $points.' points redeemed.', ['points' => $points], null, $applied);
    }
}
