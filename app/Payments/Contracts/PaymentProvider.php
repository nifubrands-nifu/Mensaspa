<?php

namespace App\Payments\Contracts;

use App\Models\Payment;
use App\Payments\PaymentRequest;
use App\Payments\PaymentResult;
use App\Payments\WebhookEvent;
use Illuminate\Http\Request;

interface PaymentProvider
{
    public static function code(): string;

    public static function label(): string;

    /** How the till shows and treats this method. Keys: method, async, whole_amount, fields[], builtin, deposit_ok. */
    public static function tender(): array;

    /** Settings the owner fills in (Admin > Payments). Each: key, label, type (text|secret|select|number|boolean|url), options, default, required, help. */
    public static function configSchema(): array;

    public function charge(PaymentRequest $request): PaymentResult;

    public function status(Payment $payment): PaymentResult;

    /** Parse an unsigned callback. Never trusted on its own: the core re-asks status(). */
    public function webhook(Request $request): ?WebhookEvent;

    public function test(): array;

    public function action(string $id, array $input = []): array;
}
