<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\MpesaC2bTransaction;
use App\Models\Order;
use App\Models\Payment;

/**
 * Customers who pay your paybill or till directly. The account number they type is matched to a booking reference
 * (BKxxxxxx) or a sale number (S-000123), and the payment is applied. Everything else waits in a list for a person.
 */
class MpesaC2bService
{
    public function __construct(private PaymentService $payments, private OrderService $orders) {}

    public function confirm(array $p): MpesaC2bTransaction
    {
        $id = (string) ($p['TransID'] ?? '');
        $tx = MpesaC2bTransaction::firstOrCreate(['trans_id' => $id], [
            'trans_type' => $p['TransactionType'] ?? null, 'amount_cents' => (int) round(((float) ($p['TransAmount'] ?? 0)) * 100), 'msisdn' => $p['MSISDN'] ?? null,
            'bill_ref' => trim((string) ($p['BillRefNumber'] ?? '')), 'first_name' => $p['FirstName'] ?? null, 'last_name' => $p['LastName'] ?? null,
            'short_code' => $p['BusinessShortCode'] ?? null, 'trans_time' => $p['TransTime'] ?? null, 'raw' => $p, 'status' => 'unmatched',
        ]);
        if ($tx->wasRecentlyCreated && $tx->bill_ref) {
            $this->match($tx, $tx->bill_ref);
        }

        return $tx;
    }

    /** Try to apply a transaction to the booking or sale named by $ref. Returns a short message. */
    public function match(MpesaC2bTransaction $tx, string $ref): string
    {
        $ref = strtoupper(trim($ref));
        if ($tx->status === 'matched') {
            return 'Already matched.';
        }
        $a = Appointment::where('ref', $ref)->first();
        if ($a && (int) $a->deposit_cents > (int) $a->deposit_paid_cents && in_array($a->status, ['pending', 'booked', 'confirmed'], true)) {
            $apply = min($tx->amount_cents, (int) $a->deposit_cents - (int) $a->deposit_paid_cents);
            $pay = $this->record($tx, $apply, ['appointment_id' => $a->id, 'kind' => 'deposit']);
            $this->payments->afterSettled($pay);
            $tx->update(['status' => 'matched', 'appointment_id' => $a->id, 'payment_id' => $pay->id]);

            return 'Applied '.money($apply).' to the deposit of booking '.$a->ref.'.'.($tx->amount_cents > $apply ? ' '.money($tx->amount_cents - $apply).' was paid over.' : '');
        }
        $o = Order::where('number', $ref)->whereIn('status', ['open', 'held'])->first();
        if ($o && $o->dueCents() > 0) {
            $apply = min($tx->amount_cents, $o->dueCents());
            $pay = $this->record($tx, $apply, ['order_id' => $o->id, 'kind' => 'sale']);
            $this->orders->afterPayment($o);
            $tx->update(['status' => 'matched', 'payment_id' => $pay->id]);

            return 'Applied '.money($apply).' to sale '.$o->number.'.';
        }

        return 'No open booking deposit or sale matches "'.$ref.'".';
    }

    private function record(MpesaC2bTransaction $tx, int $cents, array $target): Payment
    {
        return Payment::create($target + [
            'provider' => 'mpesa', 'amount_cents' => $cents, 'status' => 'succeeded', 'merchant_ref' => 'C2B-'.$tx->trans_id, 'reference' => $tx->trans_id, 'receipt' => $tx->trans_id,
            'phone' => $tx->msisdn, 'message' => 'Paid to the paybill or till', 'completed_at' => now(), 'meta' => ['c2b' => true],
        ]);
    }
}
