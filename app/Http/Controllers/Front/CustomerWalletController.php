<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\GiftCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerWalletController extends Controller
{
    public function show(Request $request, string $token)
    {
        $customer = Customer::where('wallet_token_hash', hash('sha256', $token))->whereNotNull('loyalty_enrolled_at')->firstOrFail();
        // The wallet URL is a high-entropy, unguessable bearer link. Customers are
        // managed in Back Office, so do not send OTPs or verification codes by SMS/WhatsApp.
        $request->session()->put('wallet_verified_customer_id', $customer->id);

        $customer->load(['tier', 'loyaltyTransactions', 'giftCardsReceived.transactions', 'giftCardsPurchased']);
        $orders = $customer->orders()->where('status', 'paid')->latest('closed_at')->limit(10)->get();
        $appointments = $customer->appointments()->whereIn('status', ['booked', 'confirmed', 'pending'])->where('starts_at', '>=', now())->orderBy('starts_at')->limit(5)->get();

        return view('wallet.home', [
            'customer' => $customer,
            'orders' => $orders,
            'appointments' => $appointments,
            'bookingUrl' => url('/book'),
        ]);
    }

    public function requestGiftCard(Request $request, string $token)
    {
        $customer = Customer::where('wallet_token_hash', hash('sha256', $token))->firstOrFail();
        abort_unless((int) $request->session()->get('wallet_verified_customer_id') === (int) $customer->id, 403);
        $data = $request->validate([
            'recipient_name' => 'required|string|max:120',
            'recipient_phone' => 'required|string|max:30',
            'amount' => 'required|numeric|min:100|max:100000',
            'message' => 'nullable|string|max:500',
        ]);
        $phone = app(CommsService::class)->contact($data['recipient_phone']);
        if (! $phone) return back()->withErrors(['recipient_phone' => 'Enter a valid recipient phone number.']);
        $recipient = Customer::where('wallet_phone', $phone)->orWhere('phone', $phone)->orWhere('phone', 'like', '%'.substr($phone, -9))->first();
        if (! $recipient) return back()->withErrors(['recipient_phone' => 'This phone number is not linked to a customer record. Please ask the Back Office team to create the customer first.']);
        app(\App\Services\LoyaltyService::class)->ensureWallet($recipient);
        $recipient->refresh();
        $cents = (int) round((float) $data['amount'] * 100);

        $card = GiftCard::create([
            'code' => strtoupper(Str::random(4).'-'.Str::random(4).'-'.Str::random(4)),
            'buyer_customer_id' => $customer->id,
            'recipient_customer_id' => $recipient?->id,
            'recipient_name' => $data['recipient_name'],
            'recipient_phone' => $phone,
            'message' => $data['message'] ?? null,
            'initial_value_cents' => $cents,
            'balance_cents' => 0,
            'status' => 'pending_payment',
        ]);

        return back()->with('status', 'Gift card request '.$card->code.' has been saved. It will appear in the recipient wallet after payment is confirmed.');
    }
}
