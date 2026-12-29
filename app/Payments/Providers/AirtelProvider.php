<?php

namespace App\Payments\Providers;

use App\Models\Payment;
use App\Payments\AbstractProvider;
use App\Payments\PaymentRequest;
use App\Payments\PaymentResult;
use App\Payments\WebhookEvent;
use Illuminate\Http\Request;

/** Airtel Money USSD push. Our merchant reference doubles as Airtel's transaction id. */
class AirtelProvider extends AbstractProvider
{
    public static function code(): string
    {
        return 'airtel';
    }

    public static function label(): string
    {
        return 'Airtel Money';
    }

    public static function tender(): array
    {
        return [
            'method' => 'mobile_money', 'async' => true, 'deposit_ok' => true, 'icon' => 'phone',
            'fields' => [['key' => 'phone', 'label' => 'Client Airtel number', 'type' => 'text', 'required' => true, 'placeholder' => '07xx xxx xxx']],
        ];
    }

    public static function configSchema(): array
    {
        return [
            ['key' => 'environment', 'label' => 'Environment', 'type' => 'select', 'options' => ['sandbox', 'live'], 'default' => 'sandbox', 'required' => true],
            ['key' => 'client_id', 'label' => 'Client id', 'type' => 'secret', 'required' => true],
            ['key' => 'client_secret', 'label' => 'Client secret', 'type' => 'secret', 'required' => true],
            ['key' => 'country', 'label' => 'Country code', 'type' => 'text', 'default' => 'KE', 'required' => true],
            ['key' => 'currency', 'label' => 'Currency', 'type' => 'text', 'default' => 'KES', 'required' => true],
            ['key' => 'dial_code', 'label' => 'Dial code (no +)', 'type' => 'text', 'default' => '254'],
            ['key' => 'payments_path', 'label' => 'Collection path', 'type' => 'text', 'default' => '/merchant/v2/payments/', 'help' => 'Airtel versions this path per country; confirm it in your Airtel developer account.'],
        ];
    }

    private function base(): string
    {
        return $this->cfg('environment', 'sandbox') === 'live' ? 'https://openapi.airtel.africa' : 'https://openapiuat.airtel.africa';
    }

    /** Airtel wants the number without the country code. */
    public function msisdn(string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', $raw);
        $dial = preg_replace('/\D+/', '', (string) $this->cfg('dial_code', '254'));
        if ($dial !== '' && str_starts_with($d, $dial)) {
            $d = substr($d, strlen($dial));
        }
        $d = ltrim($d, '0');

        return preg_match('/^\d{8,10}$/', $d) ? $d : null;
    }

    private function token(): ?string
    {
        return $this->cachedToken('oauth', 3000, function () {
            $r = $this->http()->post($this->base().'/auth/oauth2/token', [
                'client_id' => $this->cfg('client_id'), 'client_secret' => $this->cfg('client_secret'), 'grant_type' => 'client_credentials',
            ]);

            return $r->successful() ? $r->json('access_token') : null;
        });
    }

    private function headers(): array
    {
        return ['X-Country' => (string) $this->cfg('country', 'KE'), 'X-Currency' => (string) $this->cfg('currency', 'KES')];
    }

    public function charge(PaymentRequest $request): PaymentResult
    {
        $msisdn = $this->msisdn((string) $request->field('phone', ''));
        if (! $msisdn) {
            return PaymentResult::failed('That does not look like an Airtel number.');
        }
        $token = $this->token();
        if (! $token) {
            return PaymentResult::failed('Could not sign in to Airtel Money. Check the keys in Admin > Payments.');
        }
        $country = (string) $this->cfg('country', 'KE');
        $currency = (string) $this->cfg('currency', 'KES');
        $path = '/'.ltrim((string) $this->cfg('payments_path', '/merchant/v2/payments/'), '/');

        $r = $this->http()->withToken($token)->withHeaders($this->headers())->post($this->base().$path, [
            'reference' => mb_substr($request->description, 0, 40) ?: 'Payment',
            'subscriber' => ['country' => $country, 'currency' => $currency, 'msisdn' => $msisdn],
            'transaction' => ['amount' => $request->amount(), 'country' => $country, 'currency' => $currency, 'id' => $request->merchantRef],
        ]);

        $ok = $r->json('status.success');
        if ($r->successful() && ($ok === true || $ok === 'true')) {
            return PaymentResult::pending($request->merchantRef, 'Prompt sent. Waiting for the client to enter their Airtel Money PIN.');
        }

        return PaymentResult::failed((string) ($r->json('status.message') ?: $r->json('error_description') ?: 'Airtel Money did not accept the request.'));
    }

    public function status(Payment $payment): PaymentResult
    {
        $ref = $payment->merchant_ref;
        $token = $this->token();
        if (! $token) {
            return PaymentResult::pending($ref, 'Could not reach Airtel just now. Still waiting.');
        }
        $r = $this->http()->withToken($token)->withHeaders($this->headers())->get($this->base().'/standard/v1/payments/'.rawurlencode($ref));
        if (! $r->successful()) {
            return PaymentResult::pending($ref, 'Waiting for the client to enter their PIN.');
        }
        $airtelId = $r->json('data.transaction.airtel_money_id');
        $message = (string) $r->json('data.transaction.message');

        return match (strtoupper((string) $r->json('data.transaction.status'))) {
            'TS' => PaymentResult::succeeded($ref, 'Paid by Airtel Money'.($airtelId ? ' ('.$airtelId.')' : '').'.', [], $airtelId ?: null),
            'TF' => PaymentResult::failed($message ?: 'Airtel Money declined the payment.', $ref),
            'TA' => PaymentResult::failed('The client did not answer the prompt in time.', $ref),
            default => PaymentResult::pending($ref, 'Waiting for the client to enter their PIN.'),
        };
    }

    public function webhook(Request $request): ?WebhookEvent
    {
        $tx = $request->json('transaction');
        if (! is_array($tx) || empty($tx['id'])) {
            return null;
        }

        return new WebhookEvent((string) $tx['id'], null);
    }

    public function test(): array
    {
        if (! $this->cfg('client_id') || ! $this->cfg('client_secret')) {
            return ['ok' => false, 'message' => 'Fill in the client id and secret first.'];
        }

        return $this->token()
            ? ['ok' => true, 'message' => 'Signed in to Airtel ('.$this->cfg('environment', 'sandbox').').']
            : ['ok' => false, 'message' => 'Airtel rejected the keys.'];
    }
}
