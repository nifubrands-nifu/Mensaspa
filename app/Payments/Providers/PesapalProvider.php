<?php

namespace App\Payments\Providers;

use App\Models\Payment;
use App\Payments\AbstractProvider;
use App\Payments\PaymentRequest;
use App\Payments\PaymentResult;
use App\Payments\WebhookEvent;
use Illuminate\Http\Request;

/** Pesapal API 3.0 (cards, mobile money, bank). The client pays on Pesapal's page; we learn the result from the IPN and by asking. */
class PesapalProvider extends AbstractProvider
{
    public static function code(): string
    {
        return 'pesapal';
    }

    public static function label(): string
    {
        return 'Card / Pesapal';
    }

    public static function tender(): array
    {
        return [
            'method' => 'card', 'async' => true, 'deposit_ok' => true, 'icon' => 'card',
            'fields' => [
                ['key' => 'phone', 'label' => 'Client phone (optional)', 'type' => 'text', 'required' => false],
                ['key' => 'email', 'label' => 'Client email (optional)', 'type' => 'text', 'required' => false],
            ],
        ];
    }

    public static function configSchema(): array
    {
        return [
            ['key' => 'environment', 'label' => 'Environment', 'type' => 'select', 'options' => ['sandbox', 'live'], 'default' => 'sandbox', 'required' => true],
            ['key' => 'consumer_key', 'label' => 'Consumer key', 'type' => 'secret', 'required' => true],
            ['key' => 'consumer_secret', 'label' => 'Consumer secret', 'type' => 'secret', 'required' => true],
            ['key' => 'notify_email', 'label' => 'Fallback email for receipts', 'type' => 'text', 'default' => 'client@example.com'],
            ['key' => 'ipn_id', 'label' => 'IPN id', 'type' => 'text', 'help' => 'Filled in by the "Register IPN" action after the keys work.'],
        ];
    }

    private function base(): string
    {
        return $this->cfg('environment', 'sandbox') === 'live' ? 'https://pay.pesapal.com/v3' : 'https://cybqa.pesapal.com/pesapalv3';
    }

    private function token(): ?string
    {
        return $this->cachedToken('auth', 240, function () {
            $r = $this->http()->post($this->base().'/api/Auth/RequestToken', [
                'consumer_key' => $this->cfg('consumer_key'), 'consumer_secret' => $this->cfg('consumer_secret'),
            ]);

            return $r->successful() && ! $r->json('error') ? $r->json('token') : null;
        });
    }

    public function charge(PaymentRequest $request): PaymentResult
    {
        if (! $this->cfg('ipn_id')) {
            return PaymentResult::failed('Pesapal is not finished being set up: register the IPN in Admin > Payments.');
        }
        $token = $this->token();
        if (! $token) {
            return PaymentResult::failed('Could not sign in to Pesapal. Check the keys in Admin > Payments.');
        }
        $email = trim((string) $request->field('email', '')) ?: (string) $this->cfg('notify_email', 'client@example.com');
        $phone = preg_replace('/\D+/', '', (string) $request->field('phone', ''));

        $r = $this->http()->withToken($token)->post($this->base().'/api/Transactions/SubmitOrderRequest', [
            'id' => $request->merchantRef,
            'currency' => $request->currency,
            'amount' => $request->amount(),
            'description' => mb_substr($request->description, 0, 100) ?: 'Payment',
            'callback_url' => $request->webhookUrl,
            'notification_id' => $this->cfg('ipn_id'),
            'billing_address' => array_filter(['email_address' => $email, 'phone_number' => $phone ?: null]),
        ]);

        $tracking = $r->json('order_tracking_id');
        $url = $r->json('redirect_url');
        if ($r->successful() && $tracking && $url) {
            return PaymentResult::pending($tracking, 'Show the client the payment page. Waiting for them to pay.', [], $url);
        }

        return PaymentResult::failed((string) ($r->json('error.message') ?: $r->json('message') ?: 'Pesapal did not accept the request.'));
    }

    public function status(Payment $payment): PaymentResult
    {
        if (! $payment->reference) {
            return PaymentResult::failed('The order never reached Pesapal.');
        }
        $token = $this->token();
        if (! $token) {
            return PaymentResult::pending($payment->reference, 'Could not reach Pesapal just now. Still waiting.');
        }
        $r = $this->http()->withToken($token)->get($this->base().'/api/Transactions/GetTransactionStatusByOrderTrackingId', ['orderTrackingId' => $payment->reference]);
        if (! $r->successful()) {
            return PaymentResult::pending($payment->reference, 'Waiting for the client to pay.');
        }
        $word = strtoupper((string) $r->json('payment_status_description'));
        $code = $r->json('status_code');
        $method = $r->json('payment_method');
        $confirmation = $r->json('confirmation_code');

        if ($word === 'COMPLETED' || (int) $code === 1) {
            return PaymentResult::succeeded($payment->reference, 'Paid through Pesapal'.($method ? ' ('.$method.')' : '').'.', array_filter(['pesapal_method' => $method]), $confirmation ?: null);
        }
        if (in_array($word, ['FAILED', 'INVALID', 'REVERSED'], true)) {
            return PaymentResult::failed('Pesapal reports the payment as '.strtolower($word).'.', $payment->reference);
        }

        return PaymentResult::pending($payment->reference, 'Waiting for the client to pay.');
    }

    public function webhook(Request $request): ?WebhookEvent
    {
        // The IPN only says "this order changed" (GET or POST); the core asks status() for the truth.
        $tracking = $request->input('OrderTrackingId') ?: $request->json('OrderTrackingId');
        if (! is_string($tracking) || $tracking === '') {
            return null;
        }

        return new WebhookEvent($tracking, null);
    }

    public function action(string $id, array $input = []): array
    {
        if ($id !== 'register_ipn') {
            return parent::action($id, $input);
        }
        $token = $this->token();
        if (! $token) {
            return ['ok' => false, 'message' => 'Could not sign in to Pesapal. Check the keys.'];
        }
        $url = (string) ($input['webhook_url'] ?? '');
        if ($url === '') {
            return ['ok' => false, 'message' => 'No callback address available.'];
        }
        $r = $this->http()->withToken($token)->post($this->base().'/api/URLSetup/RegisterIPN', ['url' => $url, 'ipn_notification_type' => 'GET']);
        if ($r->successful() && $r->json('ipn_id')) {
            return ['ok' => true, 'message' => 'IPN registered.', 'config' => ['ipn_id' => $r->json('ipn_id')]];
        }

        return ['ok' => false, 'message' => (string) ($r->json('error.message') ?: 'Pesapal refused the IPN address.')];
    }

    public function test(): array
    {
        if (! $this->cfg('consumer_key') || ! $this->cfg('consumer_secret')) {
            return ['ok' => false, 'message' => 'Fill in the consumer key and secret first.'];
        }

        return $this->token()
            ? ['ok' => true, 'message' => 'Signed in to Pesapal ('.$this->cfg('environment', 'sandbox').').'.($this->cfg('ipn_id') ? '' : ' Register the IPN next.')]
            : ['ok' => false, 'message' => 'Pesapal rejected the keys.'];
    }
}
