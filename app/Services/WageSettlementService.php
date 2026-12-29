<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Payout;
use App\Models\PayoutPayment;
use App\Models\Staff;
use App\Payments\PaymentManager;
use App\Payments\Providers\MpesaProvider;
use Illuminate\Support\Str;

/**
 * Settles an approved payout over M-Pesa B2C. Money moves exactly once: a random OriginatorConversationID guards each attempt,
 * a payout with an attempt in flight (or unconfirmed after a timeout) cannot be sent again, and only a person can declare
 * a timed-out attempt "paid" or "not paid" after checking the M-Pesa statement.
 */
class WageSettlementService
{
    public function __construct(private PaymentManager $payments, private PayrollService $payroll) {}

    private function provider(): ?MpesaProvider
    {
        $p = $this->payments->make('mpesa');

        return $p instanceof MpesaProvider ? $p : null;
    }

    public function ready(): bool
    {
        return (bool) $this->provider()?->b2cReady();
    }

    private function base(): string
    {
        return $this->payments->webhookUrl('mpesa');   // https://host/api/cb/{token}
    }

    public function settle(Payout $payout, Staff $by): PayoutPayment
    {
        $payout = Payout::with('staff')->findOrFail($payout->id);
        if ($payout->status !== 'approved') {
            throw new ApiException($payout->status === 'draft' ? 'Approve the payout before paying it.' : 'This payout is '.$payout->status.'.', 'PAYOUT_STATE');
        }
        if ($payout->payments()->whereIn('status', ['pending', 'timeout', 'succeeded'])->exists()) {
            throw new ApiException('A payment for this payout is already on its way or needs checking. Look at its status first.', 'IN_FLIGHT');
        }
        $phone = $payout->staff?->payout_account ?: $payout->staff?->phone;
        $shillings = (int) round($payout->net_cents / 100);
        if ($shillings < 10) {
            throw new ApiException('M-Pesa pays at least 10 shillings. Pay this one another way.', 'AMOUNT');
        }
        if (! $phone || ! MpesaProvider::normalizePhone($phone)) {
            throw new ApiException('Add '.$payout->staff?->name.'\'s M-Pesa number under Staff > "Phone or account number for payment".', 'NO_PHONE');
        }
        $provider = $this->provider();
        if (! $provider || ! $provider->b2cReady()) {
            throw new ApiException('M-Pesa B2C is not set up. Add the B2C details under Payments > M-Pesa.', 'B2C_OFF');
        }
        $pp = PayoutPayment::create([
            'payout_id' => $payout->id, 'staff_id' => $payout->staff_id, 'method' => 'mpesa_b2c', 'amount_cents' => $shillings * 100, 'phone' => $phone, 'status' => 'pending',
            'originator_id' => (string) Str::uuid(), 'initiated_by' => $by->id, 'attempt' => $payout->payments()->count() + 1,
        ]);
        $res = $provider->b2c($pp->originator_id, $shillings, $phone, 'Wages '.$payout->ref, $this->base().'/b2c-result', $this->base().'/b2c-timeout');
        if ($res['ok']) {
            $pp->update(['conversation_id' => $res['conversation_id']]);
        } else {
            $pp->update(['status' => 'failed', 'result_desc' => mb_substr($res['message'], 0, 500), 'completed_at' => now()]);
        }
        AuditLogger::log('wage_payment_sent', $pp, ['payout' => $payout->ref, 'amount' => $shillings, 'accepted' => $res['ok']], $by->id);

        return $pp->fresh();
    }

    /** Safaricom's answer, minutes later. */
    public function handleResult(array $json): ?PayoutPayment
    {
        $r = $json['Result'] ?? [];
        $pp = PayoutPayment::where('originator_id', (string) ($r['OriginatorConversationID'] ?? ''))->first()
            ?: PayoutPayment::where('conversation_id', (string) ($r['ConversationID'] ?? '___'))->first();
        if (! $pp || $pp->status === 'succeeded') {
            return $pp;
        }
        $params = collect($r['ResultParameters']['ResultParameter'] ?? [])->mapWithKeys(fn ($x) => [$x['Key'] ?? '' => $x['Value'] ?? null]);
        $code = (string) ($r['ResultCode'] ?? '');
        $pp->raw = $json;
        $pp->result_code = $code;
        $pp->result_desc = mb_substr((string) ($r['ResultDesc'] ?? ''), 0, 500);
        if ($code === '0') {
            $receipt = (string) ($params['TransactionReceipt'] ?? $r['TransactionID'] ?? '');
            $this->succeed($pp, $receipt);
        } else {
            $pp->status = 'failed';
            $pp->completed_at = now();
            $pp->save();
        }

        return $pp->fresh();
    }

    /** No answer in time: the money may or may not have moved. A person checks. */
    public function handleTimeout(array $json): void
    {
        $r = $json['Result'] ?? $json;
        $pp = PayoutPayment::where('originator_id', (string) ($r['OriginatorConversationID'] ?? '___'))->first();
        if ($pp && $pp->status === 'pending') {
            $pp->update(['status' => 'timeout', 'result_desc' => 'No answer from M-Pesa. Check the M-Pesa statement before doing anything.', 'raw' => $json]);
        }
    }

    private function succeed(PayoutPayment $pp, string $receipt, ?Staff $by = null): void
    {
        $pp->forceFill(['status' => 'succeeded', 'transaction_id' => $receipt ?: null, 'completed_at' => now()])->save();
        $payout = Payout::find($pp->payout_id);
        $by ??= Staff::find($pp->initiated_by) ?? Staff::where('role', 'owner')->first();
        if ($payout && $payout->status === 'approved' && $by) {
            $this->payroll->markPaid($payout, 'mpesa', $receipt ?: $pp->originator_id, $by);
        }
    }

    /** After checking the statement: the money did arrive. */
    public function confirmPaid(PayoutPayment $pp, string $receipt, Staff $by): void
    {
        if (! in_array($pp->status, ['timeout', 'failed', 'pending'], true)) {
            throw new ApiException('Nothing to confirm.', 'PAYOUT_STATE');
        }
        $this->succeed($pp, $receipt, $by);
        AuditLogger::log('wage_payment_confirmed_paid', $pp, ['receipt' => $receipt], $by->id);
    }

    /** After checking the statement: no money left. The payout can be sent again. */
    public function confirmNotPaid(PayoutPayment $pp, Staff $by): void
    {
        if (! in_array($pp->status, ['timeout', 'pending'], true)) {
            throw new ApiException('Nothing to confirm.', 'PAYOUT_STATE');
        }
        $pp->update(['status' => 'failed', 'result_desc' => trim($pp->result_desc.' Confirmed not paid by '.$by->name.'.'), 'completed_at' => now()]);
        AuditLogger::log('wage_payment_confirmed_not_paid', $pp, [], $by->id);
    }
}
