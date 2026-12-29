@extends('layouts.base')
@section('title','Verify your wallet')
@section('body')
<div style="min-height:100vh;display:grid;place-items:center;padding:24px;background:#f4f6f8">
  <section style="width:min(100%,420px);background:#fff;border-radius:24px;padding:28px;box-shadow:0 16px 50px #072d5918">
    <div style="text-align:center"><img src="{{ brand_image_url(setting('spa_logo') ?: setting('booking_brand_logo'), '/brand/logo-horizontal-dark.png') }}" alt="{{ setting('business_name','MensaSpa') }}" style="max-width:190px;max-height:65px;object-fit:contain"></div>
    <h1 style="font-size:24px;margin:24px 0 8px">Verify your wallet</h1>
    <p style="color:#64748b">We sent a six-digit verification code to the phone number ending in {{ substr((string)$customer->wallet_phone,-4) }}. Enter it below to securely open your wallet on this device.</p>
    @if($errors->any())<div style="padding:12px;background:#fff1f2;color:#9f1239;border-radius:10px;margin:12px 0">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ url('/wallet/'.$token.'/verify') }}">@csrf
      <label for="code">Verification code</label>
      <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required style="display:block;width:100%;font-size:24px;letter-spacing:8px;padding:14px;border:1px solid #cbd5e1;border-radius:12px;margin:8px 0 16px">
      <button style="width:100%;padding:14px;border:0;border-radius:12px;background:#072d59;color:white;font-weight:700">Verify and open wallet</button>
    </form>
    <p style="font-size:12px;color:#64748b;margin-top:16px">The code expires in 10 minutes. If you don't receive it, check that the business messaging service is connected.</p>
  </section>
</div>
@endsection
