<?php

namespace App\Payments\Providers;

use App\Payments\AbstractProvider;
use App\Payments\PaymentRequest;
use App\Payments\PaymentResult;

/** A card terminal that is not connected to the system: the cashier records the approval code from the slip. */
class CardProvider extends AbstractProvider
{
    public static function code(): string
    {
        return 'card';
    }

    public static function label(): string
    {
        return 'Card (terminal)';
    }

    public static function tender(): array
    {
        return [
            'method' => 'card', 'async' => false, 'builtin' => true, 'icon' => 'card',
            'fields' => [['key' => 'approval', 'label' => 'Approval code from the terminal slip', 'type' => 'text', 'required' => true, 'placeholder' => '123456']],
        ];
    }

    public function charge(PaymentRequest $request): PaymentResult
    {
        $code = trim((string) $request->field('approval', ''));
        if ($code === '') {
            return PaymentResult::failed('Enter the approval code from the terminal.');
        }

        return PaymentResult::succeeded($request->merchantRef, 'Card approved ('.$code.').', [], $code);
    }
}
