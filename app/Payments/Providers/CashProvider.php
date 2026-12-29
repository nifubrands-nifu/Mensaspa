<?php

namespace App\Payments\Providers;

use App\Payments\AbstractProvider;
use App\Payments\PaymentRequest;
use App\Payments\PaymentResult;

class CashProvider extends AbstractProvider
{
    public static function code(): string
    {
        return 'cash';
    }

    public static function label(): string
    {
        return 'Cash';
    }

    public static function tender(): array
    {
        return ['method' => 'cash', 'async' => false, 'builtin' => true, 'fields' => [], 'icon' => 'cash'];
    }

    public function charge(PaymentRequest $request): PaymentResult
    {
        return PaymentResult::succeeded($request->merchantRef, 'Cash received.');
    }
}
