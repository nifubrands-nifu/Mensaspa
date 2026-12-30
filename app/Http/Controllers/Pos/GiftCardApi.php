<?php

namespace App\Http\Controllers\Pos;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\GiftCard;
use App\Models\GiftCardTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Authenticated POS gift-card lookup and atomic partial/full redemption. */
class GiftCardApi extends Controller
{
    public function lookup(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|max:80']);
        $code = strtoupper(trim($data['code']));
        $card = GiftCard::with(['recipient:id,name', 'transactions' => fn ($q) => $q->latest('id')->limit(15)])
            ->whereRaw('UPPER(code) = ?', [$code])->first();
        if (! $card) throw new ApiException('Gift card not found. Check the scanned code.', 'GIFT_CARD_NOT_FOUND', 404);
        if ($card->status !== 'active' || $card->balance_cents <= 0) throw new ApiException('Gift card is not active or has no remaining balance.', 'GIFT_CARD_UNAVAILABLE', 409);

        return $this->ok(['gift_card' => [
            'id' => $card->id, 'code' => $card->code, 'status' => $card->status,
            'recipient' => $card->recipient?->name ?: $card->recipient_name,
            'initial_value_cents' => (int) $card->initial_value_cents,
            'balance_cents' => (int) $card->balance_cents, 'expires_at' => $card->expires_at,
            'transactions' => $card->transactions->map(fn ($tx) => ['type' => $tx->type, 'amount_cents' => (int) $tx->amount_cents, 'balance_after_cents' => (int) $tx->balance_after_cents, 'note' => $tx->note, 'created_at' => $tx->created_at])->values(),
        ]]);
    }

    public function redeem(Request $request, Order $order, OrderService $orders)
    {
        $data = $request->validate(['code' => 'required|string|max:80', 'amount' => 'nullable|numeric|min:0.01', 'idempotency_key' => 'nullable|string|max:80']);
        $key = $data['idempotency_key'] ?: $request->header('Idempotency-Key') ?: (string) Str::uuid();
        if ($prior = GiftCardTransaction::where('idempotency_key', $key)->first()) {
            $payment = $prior->payment_id ? Payment::find($prior->payment_id) : null;
            return $this->ok(['duplicate' => true, 'redeemed_cents' => (int) $prior->amount_cents, 'balance_after_cents' => (int) $prior->balance_after_cents, 'payment_id' => $payment?->id, 'order' => $orders->fresh($order->id)]);
        }

        $result = DB::transaction(function () use ($data, $key, $order, $request) {
            if ($prior = GiftCardTransaction::where('idempotency_key', $key)->first()) {
                $priorPayment = $prior->payment_id ? Payment::find($prior->payment_id) : null;
                return ['duplicate' => true, 'payment_id' => $priorPayment?->id, 'redeemed_cents' => (int) $prior->amount_cents, 'balance_after_cents' => (int) $prior->balance_after_cents];
            }
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($lockedOrder->status, ['open', 'held'], true)) throw new ApiException('This sale is no longer open for payment.', 'ORDER_LOCKED', 409);
            $lockedOrder->paid_cents = (int) Payment::where('order_id', $lockedOrder->id)->where('status', 'succeeded')->sum('amount_cents');
            $due = max(0, $lockedOrder->payableCents() - $lockedOrder->paid_cents);
            if ($due <= 0) throw new ApiException('This sale has no remaining balance.', 'NOTHING_DUE', 409);

            $card = GiftCard::whereRaw('UPPER(code) = ?', [strtoupper(trim($data['code']))])->lockForUpdate()->first();
            if (! $card) throw new ApiException('Gift card not found.', 'GIFT_CARD_NOT_FOUND', 404);
            if ($card->status !== 'active') throw new ApiException('Gift card is not active. Payment must be verified before redemption.', 'GIFT_CARD_NOT_ACTIVE', 409);
            if ($card->expires_at && $card->expires_at->isPast()) {
                $card->update(['status' => 'expired']);
                throw new ApiException('Gift card has expired.', 'GIFT_CARD_EXPIRED', 409);
            }
            $balance = (int) $card->balance_cents;
            if ($balance <= 0) throw new ApiException('Gift card has no remaining balance.', 'GIFT_CARD_EMPTY', 409);
            $requested = isset($data['amount']) ? Money::toCents($data['amount']) : min($due, $balance);
            if ($requested <= 0) throw new ApiException('Redemption amount must be positive.', 'INVALID_AMOUNT', 422);
            if ($requested > $due) throw new ApiException('Gift-card redemption cannot exceed the sale balance due.', 'AMOUNT_EXCEEDS_DUE', 422);
            if ($requested > $balance) throw new ApiException('Redemption cannot exceed the gift-card balance of '.money($balance).'.', 'AMOUNT_EXCEEDS_BALANCE', 422);

            $after = $balance - $requested;
            $payment = Payment::create([
                'order_id' => $lockedOrder->id, 'gift_card_id' => $card->id, 'shift_id' => null,
                'staff_id' => $request->user()->id, 'kind' => 'sale', 'provider' => 'gift_card', 'amount_cents' => $requested,
                'status' => 'succeeded', 'merchant_ref' => 'GCR-'.$card->id.'-'.Str::upper(Str::random(12)),
                'reference' => $key, 'message' => 'Gift card redemption', 'completed_at' => now(),
            ]);
            $card->update(['balance_cents' => $after, 'status' => $after === 0 ? 'redeemed' : 'active']);
            GiftCardTransaction::create([
                'gift_card_id' => $card->id, 'payment_id' => $payment->id, 'type' => 'redeem', 'amount_cents' => $requested,
                'balance_after_cents' => $after, 'reference' => $lockedOrder->number, 'idempotency_key' => $key,
                'staff_id' => $request->user()->id, 'note' => 'POS gift card redemption against sale '.$lockedOrder->number,
            ]);
            return ['payment_id' => $payment->id, 'redeemed_cents' => $requested, 'balance_after_cents' => $after, 'card_id' => $card->id];
        }, 3);

        $freshOrder = $orders->afterPayment($order);
        return $this->ok($result + ['order' => \App\Services\OrderPresenter::make($freshOrder)]);
    }
}
