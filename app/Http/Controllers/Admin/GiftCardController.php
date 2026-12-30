<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GiftCard;
use App\Models\GiftCardTransaction;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GiftCardController extends Controller
{
    public function index()
    {
        return view('admin.gift-cards', ['cards' => GiftCard::with('buyer', 'recipient', 'paymentAttempts')->latest('id')->paginate(30)]);
    }

    public function confirmPayment(Request $request, GiftCard $giftCard)
    {
        $data = $request->validate(['payment_reference' => 'required|string|max:120', 'payment_provider' => 'required|in:mpesa,cash,card,bank,other']);
        abort_unless($giftCard->status === 'pending_payment', 409, 'This gift card is no longer awaiting payment.');
        if ($data['payment_provider'] === 'mpesa') {
            return back()->withErrors(['payment_reference' => 'M-Pesa gift-card purchases activate automatically only after a verified Daraja callback or provider status check. Do not manually activate an STK purchase here.']);
        }

        DB::transaction(function () use ($giftCard, $data) {
            $card = GiftCard::whereKey($giftCard->id)->lockForUpdate()->firstOrFail();
            if ($card->status !== 'pending_payment') abort(409, 'Gift card payment has already been confirmed.');
            if (Payment::where('gift_card_id', $card->id)->where('provider', 'mpesa')->whereIn('status', ['pending', 'succeeded'])->exists()) {
                abort(409, 'A live or successful M-Pesa STK payment is linked to this card. Wait for verified payment processing; do not manually activate it.');
            }
            $card->update([
                'status' => 'active', 'balance_cents' => $card->initial_value_cents, 'paid_at' => now(),
                'payment_provider' => $data['payment_provider'], 'payment_reference' => $data['payment_reference'],
            ]);
            GiftCardTransaction::create([
                'gift_card_id' => $card->id, 'type' => 'issue', 'amount_cents' => $card->initial_value_cents,
                'balance_after_cents' => $card->balance_cents, 'reference' => $data['payment_reference'],
                'note' => 'Gift card payment confirmed',
            ]);
        });

        $card = $giftCard->fresh('recipient');
        if ($card->recipient) {
            if (! $card->recipient->loyalty_enrolled_at) $card->recipient->forceFill(['loyalty_enrolled_at' => now()])->save();
            app(\App\Services\LoyaltyService::class)->ensureWallet($card->recipient);
            $card->recipient->refresh();
        }

        return back()->with('status', 'Payment confirmed and gift card activated.');
    }
}
