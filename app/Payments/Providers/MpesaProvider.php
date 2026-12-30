<?php

namespace App\Payments\Providers;

use App\Models\Payment;
use App\Payments\AbstractProvider;
use App\Payments\PaymentRequest;
use App\Payments\PaymentResult;
use App\Payments\WebhookEvent;
use Illuminate\Http\Request;

/** Safaricom M-Pesa Express (STK push) through the Daraja API. Amounts are whole shillings. Needs a public HTTPS address (this app is cloud, so it has one). */
class MpesaProvider extends AbstractProvider
{
    public static function code(): string
    {
        return 'mpesa';
    }

    public static function label(): string
    {
        return 'M-Pesa';
    }

    public static function tender(): array
    {
        return [
            'method' => 'mobile_money', 'async' => true, 'whole_amount' => true, 'deposit_ok' => true, 'icon' => 'phone',
            'fields' => [['key' => 'phone', 'label' => 'Client phone number', 'type' => 'text', 'required' => true, 'placeholder' => '07xx xxx xxx']],
        ];
    }

    public static function configSchema(): array
    {
        return [
            ['key' => 'environment', 'label' => 'Environment', 'type' => 'select', 'options' => ['sandbox', 'live'], 'default' => 'sandbox', 'required' => true],
            ['key' => 'consumer_key', 'label' => 'Consumer key', 'type' => 'secret', 'required' => true],
            ['key' => 'consumer_secret', 'label' => 'Consumer secret', 'type' => 'secret', 'required' => true],
            ['key' => 'shortcode', 'label' => 'Business shortcode (paybill or store number)', 'type' => 'text', 'required' => true],
            ['key' => 'passkey', 'label' => 'Lipa na M-Pesa passkey', 'type' => 'secret', 'required' => true],
            ['key' => 'transaction_type', 'label' => 'Transaction type', 'type' => 'select', 'options' => ['CustomerPayBillOnline', 'CustomerBuyGoodsOnline'], 'default' => 'CustomerPayBillOnline', 'required' => true],
            ['key' => 'till_number', 'label' => 'Till number (buy goods only)', 'type' => 'text', 'help' => 'Leave empty for paybill.'],
            ['key' => 'b2c_shortcode', 'label' => 'B2C: shortcode that pays out (wages)', 'type' => 'text', 'help' => 'The business shortcode with a B2C account. Needs Safaricom to enable B2C on it.'],
            ['key' => 'initiator_name', 'label' => 'B2C: initiator username', 'type' => 'text'],
            ['key' => 'initiator_password', 'label' => 'B2C: initiator password', 'type' => 'secret', 'help' => 'Encrypted with the certificate below on every call. Never shown again.'],
            ['key' => 'certificate', 'label' => 'B2C: Safaricom public certificate (PEM text)', 'type' => 'textarea', 'help' => 'Sandbox and production certificates are on the Daraja portal. Paste the whole BEGIN...END block.'],
            ['key' => 'security_credential', 'label' => 'B2C: ready-made security credential (instead of password and certificate)', 'type' => 'secret'],
            ['key' => 'b2c_command', 'label' => 'B2C: payment type', 'type' => 'select', 'options' => ['SalaryPayment', 'BusinessPayment', 'PromotionPayment'], 'default' => 'SalaryPayment'],
            ['key' => 'b2c_version', 'label' => 'B2C: API version', 'type' => 'select', 'options' => ['v3', 'v1'], 'default' => 'v3'],
        ];
    }

    private function base(): string
    {
        return $this->cfg('environment', 'sandbox') === 'live' ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke';
    }

    /** 0712…, 712…, +254712…, 254712… -> 254712…; null when it is not a Kenyan mobile number. */
    public static function normalizePhone(string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', $raw);
        if (str_starts_with($d, '254')) {
            $d = substr($d, 3);
        } elseif (str_starts_with($d, '0')) {
            $d = substr($d, 1);
        }

        return preg_match('/^[17]\d{8}$/', $d) ? '254'.$d : null;
    }

    private function token(): ?string
    {
        return $this->cachedToken('oauth', 3300, function () {
            $r = $this->http()->withBasicAuth((string) $this->cfg('consumer_key'), (string) $this->cfg('consumer_secret'))
                ->get($this->base().'/oauth/v1/generate', ['grant_type' => 'client_credentials']);

            return $r->successful() ? $r->json('access_token') : null;
        });
    }

    private function password(string $ts): string
    {
        return base64_encode($this->cfg('shortcode').$this->cfg('passkey').$ts);
    }

    public function charge(PaymentRequest $request): PaymentResult
    {
        $phone = self::normalizePhone((string) $request->field('phone', ''));
        if (! $phone) {
            return PaymentResult::failed('That does not look like a Safaricom number. Use 07xx xxx xxx.');
        }
        $token = $this->token();
        if (! $token) {
            return PaymentResult::failed('Could not sign in to M-Pesa. Check the keys in Admin > Payments.');
        }
        $ts = now('Africa/Nairobi')->format('YmdHis');
        $type = $this->cfg('transaction_type', 'CustomerPayBillOnline');
        $party = $type === 'CustomerBuyGoodsOnline' ? ($this->cfg('till_number') ?: $this->cfg('shortcode')) : $this->cfg('shortcode');

        $r = $this->http()->withToken($token)->post($this->base().'/mpesa/stkpush/v1/processrequest', [
            'BusinessShortCode' => $this->cfg('shortcode'),
            'Password' => $this->password($ts),
            'Timestamp' => $ts,
            'TransactionType' => $type,
            'Amount' => (int) round($request->amount()),
            'PartyA' => $phone,
            'PartyB' => $party,
            'PhoneNumber' => $phone,
            'CallBackURL' => $request->webhookUrl,
            'AccountReference' => mb_substr($request->merchantRef, 0, 12),
            'TransactionDesc' => mb_substr($request->description, 0, 13) ?: 'Payment',
        ]);

        if ($r->successful() && (string) $r->json('ResponseCode') === '0' && $r->json('CheckoutRequestID')) {
            return PaymentResult::pending($r->json('CheckoutRequestID'), 'Prompt sent to '.$phone.'. Waiting for the client to enter their PIN.', ['phone_masked' => substr($phone, 0, 6).'***'.substr($phone, -3)]);
        }

        return PaymentResult::failed((string) ($r->json('errorMessage') ?: $r->json('ResponseDescription') ?: 'M-Pesa did not accept the request.'));
    }

    public function status(Payment $payment): PaymentResult
    {
        if (! $payment->reference) {
            return PaymentResult::failed('The prompt never reached M-Pesa.');
        }
        $token = $this->token();
        if (! $token) {
            return PaymentResult::pending($payment->reference, 'Could not reach M-Pesa just now. Still waiting.');
        }
        $ts = now('Africa/Nairobi')->format('YmdHis');
        $r = $this->http()->withToken($token)->post($this->base().'/mpesa/stkpushquery/v1/query', [
            'BusinessShortCode' => $this->cfg('shortcode'),
            'Password' => $this->password($ts),
            'Timestamp' => $ts,
            'CheckoutRequestID' => $payment->reference,
        ]);
        // While the client is still deciding Safaricom answers with an error body ("being processed").
        if (! $r->successful() || $r->json('ResultCode') === null) {
            return PaymentResult::pending($payment->reference, 'Waiting for the client to enter their PIN.');
        }

        return $this->fromCode((string) $r->json('ResultCode'), (string) $r->json('ResultDesc'), $payment->reference);
    }

    private function fromCode(string $code, string $desc, ?string $ref, ?string $receipt = null): PaymentResult
    {
        if ($code === '0') {
            return PaymentResult::succeeded($ref, 'Paid by M-Pesa'.($receipt ? ' ('.$receipt.')' : '').'.', [], $receipt);
        }
        $why = match ($code) {
            '1' => 'The client does not have enough money in M-Pesa.',
            '1025', '1019', '1001' => 'The prompt could not be delivered. Try again.',
            '1032' => 'The client cancelled on their phone.',
            '1037' => 'The client did not answer the prompt in time.',
            '2001' => 'Wrong M-Pesa PIN entered.',
            default => $desc ?: 'M-Pesa declined the payment.',
        };

        return PaymentResult::failed($why, $ref);
    }

    public function webhook(Request $request): ?WebhookEvent
    {
        $cb = $request->json('Body.stkCallback');
        if (! is_array($cb) || empty($cb['CheckoutRequestID'])) {
            return null;
        }
        $receipt = null;
        $amountCents = null;
        foreach ((array) ($cb['CallbackMetadata']['Item'] ?? []) as $item) {
            if (($item['Name'] ?? '') === 'MpesaReceiptNumber') $receipt = (string) ($item['Value'] ?? '');
            if (($item['Name'] ?? '') === 'Amount' && is_numeric($item['Value'] ?? null)) $amountCents = (int) round((float) $item['Value'] * 100);
        }

        // Unsigned callback: provider status is re-queried before success is trusted.
        $result = $this->fromCode((string) ($cb['ResultCode'] ?? ''), (string) ($cb['ResultDesc'] ?? ''), $cb['CheckoutRequestID'], $receipt);
        if ($result->status === PaymentResult::SUCCEEDED && $amountCents !== null) {
            $result = PaymentResult::succeeded($result->reference, $result->message, $result->meta, $receipt, $amountCents);
        }
        return new WebhookEvent($cb['CheckoutRequestID'], $result);
    }

    // ------------------------------------------------------------------------------------------ B2C (wages) and C2B (paybill / till)
    public function b2cReady(): bool
    {
        return $this->cfg('b2c_shortcode') && $this->cfg('initiator_name') && $this->securityCredential() && $this->token();
    }

    public function securityCredential(): ?string
    {
        if ($ready = $this->cfg('security_credential')) {
            return (string) $ready;
        }
        $pw = (string) $this->cfg('initiator_password', '');
        $cert = (string) $this->cfg('certificate', '');
        if ($pw === '' || $cert === '' || ! function_exists('openssl_public_encrypt')) {
            return null;
        }
        $out = '';

        return @openssl_public_encrypt($pw, $out, $cert, OPENSSL_PKCS1_PADDING) ? base64_encode($out) : null;
    }

    /** Send money to a phone. The answer only says the request was accepted: the result arrives later on the result URL. */
    public function b2c(string $originatorId, int $amountShillings, string $phone, string $remarks, string $resultUrl, string $timeoutUrl): array
    {
        $token = $this->token();
        $cred = $this->securityCredential();
        $msisdn = self::normalizePhone($phone);
        if (! $token || ! $cred || ! $msisdn || ! $this->cfg('b2c_shortcode') || ! $this->cfg('initiator_name')) {
            return ['ok' => false, 'message' => 'M-Pesa B2C is not fully set up or the phone number is wrong.', 'conversation_id' => null];
        }
        $r = $this->http()->withToken($token)->post($this->base().'/mpesa/b2c/'.$this->cfg('b2c_version', 'v3').'/paymentrequest', [
            'OriginatorConversationID' => $originatorId, 'InitiatorName' => $this->cfg('initiator_name'), 'SecurityCredential' => $cred,
            'CommandID' => $this->cfg('b2c_command', 'SalaryPayment'), 'Amount' => $amountShillings, 'PartyA' => $this->cfg('b2c_shortcode'), 'PartyB' => $msisdn,
            'Remarks' => mb_substr($remarks, 0, 100) ?: 'Wages', 'QueueTimeOutURL' => $timeoutUrl, 'ResultURL' => $resultUrl, 'Occasion' => mb_substr($remarks, 0, 100),
        ]);
        if ($r->successful() && (string) $r->json('ResponseCode') === '0') {
            return ['ok' => true, 'message' => (string) $r->json('ResponseDescription'), 'conversation_id' => $r->json('ConversationID')];
        }

        return ['ok' => false, 'message' => (string) ($r->json('errorMessage') ?: $r->json('ResponseDescription') ?: 'M-Pesa did not accept the request.'), 'conversation_id' => null];
    }

    public function action(string $id, array $input = []): array
    {
        if ($id === 'register_c2b') {
            $token = $this->token();
            if (! $token || ! $this->cfg('shortcode')) {
                return ['ok' => false, 'message' => 'Save the keys and shortcode first.'];
            }
            $base = rtrim((string) ($input['callback_base'] ?? ''), '/');
            $r = $this->http()->withToken($token)->post($this->base().'/mpesa/c2b/v2/registerurl', [
                'ShortCode' => $this->cfg('shortcode'), 'ResponseType' => 'Completed', 'ConfirmationURL' => $base.'/c2b-confirmation', 'ValidationURL' => $base.'/c2b-validation',
            ]);
            $desc = (string) ($r->json('ResponseDescription') ?: $r->json('errorMessage') ?: $r->body());

            return ['ok' => $r->successful() && (string) $r->json('ResponseCode', '0') === '0', 'message' => 'Safaricom: '.$desc];
        }

        return parent::action($id, $input);
    }

    public function test(): array
    {
        if (! $this->cfg('consumer_key') || ! $this->cfg('consumer_secret')) {
            return ['ok' => false, 'message' => 'Fill in the consumer key and secret first.'];
        }

        return $this->token()
            ? ['ok' => true, 'message' => 'Signed in to Daraja ('.$this->cfg('environment', 'sandbox').').']
            : ['ok' => false, 'message' => 'Safaricom rejected the keys.'];
    }
}
