<?php

namespace App\Payments;

use App\Models\Payment;
use App\Payments\Contracts\PaymentProvider;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

abstract class AbstractProvider implements PaymentProvider
{
    /** @param array<string,mixed> $config the saved settings, already decrypted */
    public function __construct(protected array $config = []) {}

    public static function configSchema(): array
    {
        return [];
    }

    public function webhook(Request $request): ?WebhookEvent
    {
        return null;
    }

    public function action(string $id, array $input = []): array
    {
        return ['ok' => false, 'message' => 'This provider has no action called '.$id.'.'];
    }

    public function test(): array
    {
        return ['ok' => true, 'message' => 'Nothing to test.'];
    }

    protected function cfg(string $key, mixed $default = null): mixed
    {
        $v = $this->config[$key] ?? null;

        return $v === null || $v === '' ? $default : $v;
    }

    /** An HTTP client with a sane timeout. A provider must never hang the till. */
    protected function http(): PendingRequest
    {
        return Http::timeout(20)->connectTimeout(8)->acceptJson();
    }

    protected function cachedToken(string $name, int $ttlSeconds, \Closure $fetch): ?string
    {
        $key = 'pay-token:'.static::code().':'.$name.':'.substr(sha1(json_encode($this->config)), 0, 12);
        $token = Cache::get($key);
        if (! $token) {
            $token = $fetch();
            $token && Cache::put($key, $token, max(30, $ttlSeconds));
        }

        return $token;
    }

    public function status(Payment $payment): PaymentResult
    {
        return $payment->status === 'succeeded'
            ? PaymentResult::succeeded($payment->reference, 'Paid.', [], $payment->receipt)
            : PaymentResult::pending($payment->reference, 'Waiting.');
    }
}
