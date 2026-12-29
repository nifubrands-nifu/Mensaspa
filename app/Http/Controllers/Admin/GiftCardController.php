<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GiftCard;
use App\Models\GiftCardTransaction;
use App\Models\MessageTemplate;
use App\Services\Comms\CommsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GiftCardController extends Controller
{
    public function index()
    {
        return view('admin.gift-cards', ['cards' => GiftCard::with('buyer', 'recipient')->latest('id')->paginate(30)]);
    }

    public function confirmPayment(Request $request, GiftCard $giftCard)
    {
        $data = $request->validate(['payment_reference' => 'required|string|max:120', 'payment_provider' => 'required|in:mpesa,cash,card,bank,other']);
        abort_unless($giftCard->status === 'pending_payment', 409, 'This gift card is no longer awaiting payment.');

        DB::transaction(function () use ($giftCard, $data) {
            $card = GiftCard::whereKey($giftCard->id)->lockForUpdate()->firstOrFail();
            if ($card->status !== 'pending_payment') abort(409, 'Gift card payment has already been confirmed.');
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
            MessageTemplate::firstOrCreate(
                ['event' => 'gift_card_received', 'audience' => 'customer'],
                ['name' => 'Gift card received', 'sms_body' => 'You have received a '.setting('business_name','MensaSpa').' gift card worth {value}. Code: {code}. Wallet: {wallet_link}', 'whatsapp_body' => 'You have received a '.setting('business_name','MensaSpa').' gift card worth {value}. Code: {code}. Wallet: {wallet_link}', 'channels' => ['whatsapp', 'sms'], 'active' => true, 'is_marketing' => false]
            );
            app(CommsService::class)->toCustomer('gift_card_received', $card->recipient, ['value' => number_format($card->initial_value_cents / 100, 2), 'code' => $card->code, 'wallet_link' => $card->recipient->walletUrl()]);
        }

        return back()->with('status', 'Payment confirmed and gift card activated.');
    }
}
