<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\GiftCard;
use App\Models\Payment;
use App\Payments\PaymentManager;
use App\Payments\PaymentRequest;
use App\Services\PaymentService;
use App\Services\Comms\CommsService;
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

        $customer->load(['tier', 'loyaltyTransactions', 'giftCardsReceived.transactions', 'giftCardsPurchased.transactions', 'giftCardsPurchased.paymentAttempts']);
        foreach ($customer->giftCardsReceived->concat($customer->giftCardsPurchased) as $giftCard) {
            $svg = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(new \BaconQrCode\Renderer\RendererStyle\RendererStyle(130, 1), new \BaconQrCode\Renderer\Image\SvgImageBackEnd)))->writeString($giftCard->code);
            $giftCard->setAttribute('qr_data_uri', 'data:image/svg+xml;base64,'.base64_encode($svg));
        }
        $orders = $customer->orders()->where('status', 'paid')->latest('closed_at')->limit(10)->get();
        $appointments = $customer->appointments()->whereIn('status', ['booked', 'confirmed', 'pending'])->where('starts_at', '>=', now())->orderBy('starts_at')->limit(5)->get();

        return view('wallet.home', [
            'customer' => $customer,
            'orders' => $orders,
            'appointments' => $appointments,
            'bookingUrl' => url('/book'),
        ]);
    }

    public function requestGiftCard(Request $request, string $token, PaymentManager $manager, PaymentService $payments)
    {
        $customer = Customer::where('wallet_token_hash', hash('sha256', $token))->firstOrFail();
        abort_unless((int) $request->session()->get('wallet_verified_customer_id') === (int) $customer->id, 403);
        $data = $request->validate([
            'recipient_name' => 'required|string|max:120',
            'recipient_phone' => 'required|string|max:30',
            'amount' => 'required|numeric|min:100|max:100000',
            'message' => 'nullable|string|max:500',
            'payer_phone' => 'nullable|string|max:30',
        ]);
        $phone = app(CommsService::class)->contact($data['recipient_phone']);
        if (! $phone) return back()->withErrors(['recipient_phone' => 'Enter a valid recipient phone number.']);
        $recipient = Customer::where('wallet_phone', $phone)->orWhere('phone', $phone)->orWhere('phone', 'like', '%'.substr($phone, -9))->first();
        if (! $recipient) return back()->withErrors(['recipient_phone' => 'This phone number is not linked to a customer record. Please ask the Back Office team to create the customer first.']);
        app(\App\Services\LoyaltyService::class)->ensureWallet($recipient);
        $recipient->refresh();
        $cents = (int) round((float) $data['amount'] * 100);

        $mpesaRow = $manager->row('mpesa');
        if (! $mpesaRow || ! $mpesaRow->enabled) return back()->withErrors(['amount' => 'M-Pesa STK Push is not enabled. Please contact the spa or try again later.'])->withInput();
        $payer = app(\App\Services\CommsService::class)->contact($data['payer_phone'] ?? $customer->wallet_phone ?? $customer->phone);
        if (! $payer) return back()->withErrors(['payer_phone' => 'Enter a valid Kenyan M-Pesa phone number for payment.'])->withInput();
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
        $payment = Payment::create([
            'gift_card_id' => $card->id, 'kind' => 'gift_card', 'provider' => 'mpesa', 'amount_cents' => $cents,
            'status' => 'pending', 'merchant_ref' => 'GC-'.$card->id.'-'.strtoupper(Str::random(10)), 'phone' => $payer,
            'meta' => ['gift_card_code' => $card->code, 'buyer_customer_id' => $customer->id],
        ]);
        $provider = $manager->make('mpesa');
        try {
            $result = $provider->charge(new PaymentRequest(
                merchantRef: $payment->merchant_ref, amountCents: $cents, currency: (string) setting('currency', 'KES'),
                description: 'MensaSpa Gift Card '.$card->code, webhookUrl: $manager->webhookUrl('mpesa'),
                fields: ['phone' => $payer], dueCents: $cents, customer: $customer,
            ));
        } catch (\Throwable $e) {
            report($e); $result = \App\Payments\PaymentResult::failed('M-Pesa request could not be started. Please try again.');
        }
        $payment = $payments->settle($payment, $result);
        $payments->afterSettled($payment);
        if ($payment->status === 'failed') {
            $card->update(['status' => 'cancelled']);
            return back()->withErrors(['amount' => 'M-Pesa did not start the payment: '.$payment->message])->withInput();
        }
        return back()->with('status', 'M-Pesa STK Push sent to '.$payer.'. Gift card '.$card->code.' remains pending until Safaricom confirms payment.');
    }
}
