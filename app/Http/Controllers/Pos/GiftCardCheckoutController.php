<?php

namespace App\Http\Controllers\Pos;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\GiftCardCheckoutSession;
use App\Models\Order;
use App\Models\Payment;
use App\Models\GiftCardTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Customer-presented QR checkout sessions for gift-card tender. */
class GiftCardCheckoutController extends Controller
{
    public function create(Request $request, Order $order)
    {
        abort_unless(in_array($order->status, ['open', 'held'], true), 409);
        $paid = (int) Payment::where('order_id', $order->id)->where('status', 'succeeded')->sum('amount_cents');
        $due = max(0, $order->payableCents() - $paid);
        if ($due <= 0) throw new ApiException('This sale has no remaining balance.', 'NOTHING_DUE', 409);
        $token = Str::random(64);
        $session = GiftCardCheckoutSession::create([
            'order_id' => $order->id, 'token_hash' => hash('sha256', $token), 'status' => 'waiting',
            'expires_at' => now()->addMinutes(5), 'idempotency_key' => 'GCP-'.Str::uuid(),
        ]);
        $url = route('gift-card.checkout.show', ['token' => $token]);
        $svg = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(new \BaconQrCode\Renderer\RendererStyle\RendererStyle(260, 2), new \BaconQrCode\Renderer\Image\SvgImageBackEnd)))->writeString($url);
        return response()->json(['session_id' => $session->id, 'checkout_url' => $url, 'qr_data_uri' => 'data:image/svg+xml;base64,'.base64_encode($svg), 'expires_at' => $session->expires_at, 'due_cents' => $due]);
    }

    public function show(string $token)
    {
        $session = $this->session($token);
        $paid = (int) Payment::where('order_id', $session->order_id)->where('status', 'succeeded')->sum('amount_cents');
        $dueCents = max(0, $session->order->payableCents() - $paid);
        if ($session->status !== 'waiting') return view('gift-card.checkout', ['session' => $session, 'token' => $token, 'done' => true, 'dueCents' => $dueCents]);
        return view('gift-card.checkout', ['session' => $session, 'token' => $token, 'done' => false, 'dueCents' => $dueCents]);
    }

    public function authorize(Request $request, string $token)
    {
        $data = $request->validate(['code' => 'required|string|max:80', 'amount' => 'required|numeric|min:0.01']);
        $session = $this->session($token);
        if ($session->status !== 'waiting') return back()->withErrors(['code' => 'This checkout session is no longer waiting for payment.']);
        $order = $session->order;
        $paid = (int) Payment::where('order_id', $order->id)->where('status', 'succeeded')->sum('amount_cents');
        $due = max(0, $order->payableCents() - $paid);
        $amount = (int) round((float) $data['amount'] * 100);
        if ($amount > $due) return back()->withErrors(['amount' => 'Amount cannot exceed the remaining sale total.'])->withInput();
        // Verify current card status/balance on the customer device, but final redemption is revalidated atomically at POS.
        $card = \App\Models\GiftCard::whereRaw('UPPER(code) = ?', [strtoupper(trim($data['code']))])->first();
        if (! $card || $card->status !== 'active' || $card->balance_cents < $amount || ($card->expires_at && $card->expires_at->isPast())) {
            return back()->withErrors(['code' => 'Gift card is invalid, inactive, expired, or has insufficient balance.'])->withInput();
        }
        $session->update(['gift_card_code' => strtoupper(trim($data['code'])), 'amount_cents' => $amount, 'status' => 'authorized', 'authorized_at' => now()]);
        return view('gift-card.checkout', ['session' => $session->fresh(), 'token' => $token, 'done' => true, 'authorized' => true, 'dueCents' => $due]);
    }


    public function publicStatus(string $token)
    {
        $session = GiftCardCheckoutSession::where('token_hash', hash('sha256', $token))->firstOrFail();
        if ($session->expires_at->isPast() && in_array($session->status, ['waiting', 'authorized'], true)) $session->update(['status' => 'expired']);
        return response()->json(['status' => $session->status]);
    }

    public function poll(Request $request, Order $order, int $sessionId)
    {
        $session = GiftCardCheckoutSession::where('id', $sessionId)->where('order_id', $order->id)->firstOrFail();
        if ($session->expires_at->isPast() && $session->status === 'waiting') $session->update(['status' => 'expired']);
        return response()->json(['status' => $session->status, 'amount_cents' => $session->amount_cents, 'expires_at' => $session->expires_at]);
    }

    public function consume(Request $request, Order $order, int $sessionId, GiftCardApi $giftCards)
    {
        $session = GiftCardCheckoutSession::where('id', $sessionId)->where('order_id', $order->id)->firstOrFail();
        if ($session->status !== 'authorized' || $session->expires_at->isPast()) throw new ApiException('Customer has not authorized this gift-card checkout or the session expired.', 'CHECKOUT_NOT_AUTHORIZED', 409);
        $redeemRequest = Request::create('/api/orders/'.$order->id.'/gift-cards/redeem', 'POST', [
            'code' => $session->gift_card_code, 'amount' => $session->amount_cents / 100, 'idempotency_key' => $session->idempotency_key,
        ]);
        $redeemRequest->setUserResolver(fn () => $request->user());
        $response = $giftCards->redeem($redeemRequest, $order, app(\App\Services\OrderService::class));
        $payload = $response->getData(true);
        if (($payload['ok'] ?? false) || isset($payload['data']['redeemed_cents']) || isset($payload['redeemed_cents'])) {
            $session->update(['status' => 'completed', 'completed_at' => now(), 'gift_card_code' => null]);
        }
        return $response;
    }

    private function session(string $token): GiftCardCheckoutSession
    {
        $session = GiftCardCheckoutSession::with('order')->where('token_hash', hash('sha256', $token))->firstOrFail();
        if ($session->expires_at->isPast() && in_array($session->status, ['waiting', 'authorized'], true)) {
            $session->update(['status' => 'expired']);
            abort(410, 'Gift-card checkout session expired. Return to the POS to start again.');
        }
        return $session;
    }
}
