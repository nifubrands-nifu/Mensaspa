<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\GiftCard;
use App\Models\GiftCardTransaction;
use App\Models\MessageTemplate;
use App\Services\Comms\CommsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerWalletController extends Controller
{
    public function show(Request $request, string $token)
    {
        $customer = Customer::where('wallet_token_hash', hash('sha256', $token))->whereNotNull('loyalty_enrolled_at')->firstOrFail();
        $verified = (int) $request->session()->get('wallet_verified_customer_id') === (int) $customer->id;
        if (! $verified) {
            $this->sendOtp($customer);
            return view('wallet.verify', ['customer' => $customer, 'token' => $token]);
        }

        $customer->load(['tier', 'loyaltyTransactions', 'giftCardsReceived.transactions', 'giftCardsPurchased']);
        $orders = $customer->orders()->where('status', 'paid')->latest('closed_at')->limit(10)->get();
        $appointments = $customer->appointments()->whereIn('status', ['booked', 'confirmed', 'pending'])->where('starts_at', '>=', now())->orderBy('starts_at')->limit(5)->get();

        return view('wallet.home', [
            'customer' => $customer,
            'orders' => $orders,
            'appointments' => $appointments,
            'bookingUrl' => url('/book'),
            'brandLogo' => brand_image_url(setting('spa_logo') ?: setting('booking_brand_logo'), '/brand/logo-horizontal-dark.png'),
        ]);
    }

    private function sendOtp(Customer $customer): void
    {
        if (! $customer->wallet_otp_expires_at || $customer->wallet_otp_expires_at->isPast()) {
            $code = (string) random_int(100000, 999999);
            $customer->forceFill(['wallet_otp_hash' => hash('sha256', $code), 'wallet_otp_expires_at' => now()->addMinutes(10)])->save();
            MessageTemplate::firstOrCreate(
                ['event' => 'wallet_otp', 'audience' => 'customer'],
                ['name' => 'Customer wallet verification', 'sms_body' => 'Your '.setting('business_name', 'MensaSpa').' wallet verification code is {code}. It expires in 10 minutes.', 'channels' => ['whatsapp', 'sms'], 'active' => true, 'is_marketing' => false]
            );
            app(CommsService::class)->toCustomer('wallet_otp', $customer, ['code' => $code]);
        }
    }

    public function verify(Request $request, string $token)
    {
        $customer = Customer::where('wallet_token_hash', hash('sha256', $token))->firstOrFail();
        $data = $request->validate(['code' => 'required|digits:6']);
        abort_if(! $customer->wallet_otp_hash || ! $customer->wallet_otp_expires_at || $customer->wallet_otp_expires_at->isPast(), 419, 'Verification code expired. Reopen your wallet to request another code.');
        if (! hash_equals($customer->wallet_otp_hash, hash('sha256', $data['code']))) {
            return back()->withErrors(['code' => 'That verification code is incorrect.']);
        }
        $customer->forceFill(['wallet_otp_hash' => null, 'wallet_otp_expires_at' => null])->save();
        $request->session()->put('wallet_verified_customer_id', $customer->id);

        return redirect('/wallet/'.$token);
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
        if (! $recipient) {
            $recipient = Customer::create([
                'name' => $data['recipient_name'], 'phone' => $phone, 'source' => 'gift_card',
                'card_number' => \App\Services\LoyaltyService::newCardNumber(),
            ]);
            app(\App\Services\LoyaltyService::class)->ensureWallet($recipient);
            $recipient->refresh();
        }
        if (! $recipient->loyalty_enrolled_at) $recipient->forceFill(['loyalty_enrolled_at' => now()])->save();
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
