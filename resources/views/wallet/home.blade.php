@extends('layouts.base')
@section('title','My Wallet')
@section('body')
@php($brand = setting('business_name','MensaSpa'))
@php($walletPrimary = setting('wallet_brand_color','#072d59'))
@php($walletAccent = setting('wallet_accent_color','#fd6e88'))
@php($walletBackground = setting('wallet_background_color','#f4f6f8'))
@php($walletLogo = brand_image_url(setting('wallet_brand_logo') ?: setting('spa_logo') ?: setting('booking_brand_logo'), '/brand/logo-horizontal-dark.png'))
<div style="min-height:100vh;background:{{ $walletBackground }};padding:18px 14px 48px">
  <main style="max-width:760px;margin:auto">
    <header style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 4px 22px">
      <img src="{{ $walletLogo }}" alt="{{ $brand }}" style="max-width:175px;max-height:58px;object-fit:contain">
      <span style="font-size:12px;background:#e1f4ec;color:#166534;padding:7px 12px;border-radius:30px;font-weight:700">LOYALTY MEMBER</span>
    </header>
    @if(session('status'))<div style="padding:13px;background:#e8f5ee;color:#166534;border-radius:12px;margin-bottom:14px">{{ session('status') }}</div>@endif
    @if($errors->any())<div style="padding:13px;background:#fff1f2;color:#9f1239;border-radius:12px;margin-bottom:14px">{{ $errors->first() }}</div>@endif
    <section style="background:linear-gradient(135deg,{{ $walletPrimary }},{{ $walletAccent }});color:white;border-radius:24px;padding:25px;box-shadow:0 12px 35px #072d5928;position:relative;overflow:hidden">
      @if(setting('wallet_banner_image'))<img src="{{ brand_image_url(setting('wallet_banner_image')) }}" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.18;border-radius:24px">@endif
      <div style="position:relative;z-index:1"><div style="font-size:13px;opacity:.8">WELCOME BACK</div>
      <h1 style="font-size:27px;margin:7px 0 24px">{{ $customer->name }}</h1>
      <div style="font-size:12px;opacity:.75">YOUR LOYALTY POINTS</div>
      <div style="font-size:42px;font-weight:800;letter-spacing:-1px">{{ number_format($customer->points_balance) }}</div>
      <div style="display:flex;justify-content:space-between;gap:10px;margin-top:16px;padding-top:15px;border-top:1px solid #ffffff35;font-size:13px">
        <span>{{ $customer->tier?->name ?? 'Loyalty member' }}</span><span>{{ $customer->visits }} visits</span>
      </div></div>
    </section>
    <nav style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:16px 0">
      <a href="{{ $bookingUrl }}" style="text-decoration:none;background:white;border-radius:16px;padding:18px;color:{{ $walletPrimary }};font-weight:750">📅 Book online <small style="display:block;color:#64748b;font-weight:400;margin-top:5px">Reserve your next visit</small></a>
      <a href="#giftcards" style="text-decoration:none;background:white;border-radius:16px;padding:18px;color:{{ $walletPrimary }};font-weight:750">🎁 Gift cards <small style="display:block;color:#64748b;font-weight:400;margin-top:5px">View and send gifts</small></a>
      <a href="#points" style="text-decoration:none;background:white;border-radius:16px;padding:18px;color:{{ $walletPrimary }};font-weight:750">⭐ Points history <small style="display:block;color:#64748b;font-weight:400;margin-top:5px">See how you earned points</small></a>
      <a href="#reviews" style="text-decoration:none;background:white;border-radius:16px;padding:18px;color:{{ $walletPrimary }};font-weight:750">💬 Leave a review <small style="display:block;color:#64748b;font-weight:400;margin-top:5px">Review a recent visit</small></a>
    </nav>
    <section id="points" style="background:white;border-radius:18px;padding:20px;margin:14px 0">
      <h2 style="font-size:19px;margin:0 0 14px">Points activity</h2>
      @forelse($customer->loyaltyTransactions as $tx)
        <div style="display:flex;justify-content:space-between;gap:14px;padding:12px 0;border-bottom:1px solid #edf0f3">
          <div><strong style="display:block;font-size:14px">{{ $tx->note ?: ucfirst($tx->type) }}</strong><small style="color:#64748b">{{ $tx->created_at->format('d M Y, H:i') }} · {{ ucfirst($tx->type) }}</small></div>
          <div style="text-align:right;white-space:nowrap"><strong style="color:{{ $tx->points >= 0 ? '#15803d' : '#b91c1c' }}">{{ $tx->points > 0 ? '+' : '' }}{{ number_format($tx->points) }}</strong><small style="display:block;color:#64748b">Balance {{ number_format($tx->balance_after) }}</small></div>
        </div>
      @empty <p style="color:#64748b">Your points activity will appear here after your first qualifying visit.</p> @endforelse
    </section>
    <section id="giftcards" style="background:white;border-radius:18px;padding:20px;margin:14px 0">
      <h2 style="font-size:19px;margin:0 0 12px">Gift cards received</h2>
      @forelse($customer->giftCardsReceived->where('status','active') as $card)
        <div style="position:relative;overflow:hidden;background:{{ setting('gift_card_brand_color','#072d59') }};color:{{ setting('gift_card_text_color','#ffffff') }};border:1px solid {{ setting('gift_card_accent_color','#fd6e88') }};border-radius:14px;padding:15px;margin:10px 0">
          @if(setting('gift_card_background_image'))<img src="{{ brand_image_url(setting('gift_card_background_image')) }}" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.3">@endif
          <div style="position:relative;z-index:1">
          @if(setting('gift_card_brand_logo'))<img src="{{ brand_image_url(setting('gift_card_brand_logo')) }}" alt="{{ $brand }}" style="max-width:130px;max-height:42px;object-fit:contain">@endif
          <strong style="display:block;margin-top:8px">{{ setting('gift_card_title',$brand.' Gift Card') }}</strong>
          @if(setting('gift_card_message'))<div style="color:{{ setting('gift_card_accent_color','#fd6e88') }};font-size:12px">{{ setting('gift_card_message') }}</div>@endif<div style="font-size:25px;font-weight:800;margin:7px 0">{{ money($card->balance_cents) }}</div>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:12px"><div style="font-size:13px;color:#64748b">Code: <strong>{{ $card->code }}</strong></div><img src="{{ $card->qr_data_uri }}" alt="Gift card QR code" style="width:76px;height:76px;background:white;border-radius:8px;padding:4px"></div>
          @if($card->expires_at)<small>Expires {{ $card->expires_at->format('d M Y') }}</small>@endif
          @foreach($card->transactions as $tx)<small style="display:block;margin-top:5px;opacity:.85">{{ $tx->created_at->format('d M Y H:i') }} · {{ ucfirst($tx->type) }} · {{ money($tx->amount_cents) }} · Balance {{ money($tx->balance_after_cents) }}</small>@endforeach
          </div>
        </div>
      @empty <p style="color:#64748b">Gift cards assigned to your customer account will appear here.</p> @endforelse
      @if($customer->giftCardsPurchased->isNotEmpty())
        <h3 style="font-size:16px;margin:18px 0 8px">Gift cards you sent</h3>
        @foreach($customer->giftCardsPurchased as $sent)
          <div style="padding:10px 0;border-bottom:1px solid #edf0f3;display:flex;justify-content:space-between;gap:12px">
            <span><strong>{{ $sent->recipient_name }}</strong><small style="display:block;color:#64748b">{{ $sent->recipient_phone }} · {{ $sent->code }}</small><small style="display:block;color:#64748b">Value {{ money($sent->initial_value_cents) }} · Balance {{ money($sent->balance_cents) }}</small><img src="{{ $sent->qr_data_uri }}" alt="Gift card QR code" style="width:76px;height:76px;background:white;border-radius:8px;padding:4px;margin-top:6px">@foreach($sent->paymentAttempts as $attempt)<small style="display:block;color:#64748b">Payment {{ ucfirst($attempt->status) }} · {{ money($attempt->amount_cents) }}{{ $attempt->receipt ? ' · Receipt '.$attempt->receipt : '' }}</small>@endforeach @foreach($sent->transactions as $tx)<small style="display:block;color:#64748b">{{ $tx->created_at->format('d M Y H:i') }} · {{ ucfirst($tx->type) }} · {{ money($tx->amount_cents) }} · Balance {{ money($tx->balance_after_cents) }}</small>@endforeach</span>
            <span style="font-size:12px;color:#64748b">{{ str_replace('_',' ',ucfirst($sent->status)) }}</span>
          </div>
        @endforeach
      @endif
      <h3 style="font-size:16px;margin:22px 0 8px">Send someone a gift</h3>
      <p style="font-size:13px;color:#64748b">Enter the recipient's phone number. The recipient must already be registered as a customer in Back Office.</p>
      <form method="post" action="{{ url('/wallet/'.request()->route('token').'/gift-cards') }}" style="display:grid;gap:10px">@csrf
        <input name="recipient_name" placeholder="Recipient name" required maxlength="120" style="padding:12px;border:1px solid #cbd5e1;border-radius:10px">
        <input name="recipient_phone" placeholder="Recipient phone number" required style="padding:12px;border:1px solid #cbd5e1;border-radius:10px">
        <input name="payer_phone" placeholder="Your M-Pesa number (e.g. 07xx xxx xxx)" value="{{ old('payer_phone',$customer->wallet_phone ?: $customer->phone) }}" required style="padding:12px;border:1px solid #cbd5e1;border-radius:10px">
        <input name="amount" type="number" min="100" max="100000" step="1" placeholder="Gift value (KES)" required style="padding:12px;border:1px solid #cbd5e1;border-radius:10px">
        <textarea name="message" placeholder="Personal message (optional)" maxlength="500" style="padding:12px;border:1px solid #cbd5e1;border-radius:10px"></textarea>
        <button style="padding:13px;border:0;border-radius:10px;background:#072d59;color:white;font-weight:700">Buy gift card · Send M-Pesa STK Push</button>
      </form>
      <p style="font-size:11px;color:#64748b;margin-top:10px">Your phone receives an M-Pesa STK prompt. Gift cards activate only after a verified Safaricom payment callback or payment status check.</p>
    </section>
    <section id="reviews" style="background:white;border-radius:18px;padding:20px;margin:14px 0">
      <h2 style="font-size:19px;margin:0 0 12px">Review a recent visit</h2>
      @forelse($orders->whereNotNull('feedback_token') as $order)
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid #edf0f3">
          <span><strong>{{ $order->number }}</strong><small style="display:block;color:#64748b">{{ $order->closed_at?->format('d M Y') }}</small></span>
          <a href="{{ $order->feedbackUrl() }}" style="color:#072d59;font-weight:700">Leave review →</a>
        </div>
      @empty <p style="color:#64748b">Your completed visits with available feedback links will appear here.</p> @endforelse
    </section>
    <section style="background:white;border-radius:18px;padding:20px;margin:14px 0">
      <h2 style="font-size:19px;margin:0 0 12px">Upcoming bookings</h2>
      @forelse($appointments as $appointment)
        <div style="padding:10px 0;border-bottom:1px solid #edf0f3"><strong>{{ $appointment->starts_at->format('D, d M Y · H:i') }}</strong><small style="display:block;color:#64748b">Booking {{ $appointment->ref }} · {{ ucfirst($appointment->status) }}</small></div>
      @empty <p style="color:#64748b">You have no upcoming bookings.</p> @endforelse
    </section>
    <footer style="text-align:center;color:#64748b;font-size:12px;padding:20px">Your {{ $brand }} customer wallet · Your personal customer wallet</footer>
  </main>
</div>
@endsection
