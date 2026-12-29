@extends('layouts.base')
@section('title','Your booking')
@section('body')
<div class="pub"><div class="pub__wrap">
  <header><img src="{{ branding_asset_url(setting('booking_brand_logo'), setting('spa_logo')) ?: '/brand/logo-horizontal-dark.png' }}" alt="{{ $spaName }}"></header>
  <div class="card">
    @if(session('status'))<div class="flash ok">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="flash bad">{{ $errors->first() }}</div>@endif
    <div class="row between"><h2 class="display">Booking {{ $a->ref }}</h2><span class="chip {{ in_array($a->status,['confirmed','booked'])?'chip-ok':($a->status==='pending'?'chip-warn':'chip-bad') }}">{{ $a->status === 'pending' ? 'Waiting for deposit' : str_replace('_',' ',ucfirst($a->status)) }}</span></div>
    <p style="font-size:18px"><b>{{ $a->starts_at->format('l j F Y, H:i') }}</b></p>
    @foreach($a->items as $i)<div style="padding:8px 0;border-bottom:1px solid var(--line)"><b>{{ $i->name }}</b><div class="muted">{{ $i->starts_at->format('H:i') }} · {{ $i->duration_min }} min · with {{ $i->staff?->name }}</div></div>@endforeach
    <p style="margin-top:12px">Total <b>{{ money($a->totalCents()) }}</b>@if($a->deposit_cents) · Deposit {{ money($a->deposit_paid_cents) }} of {{ money($a->deposit_cents) }} paid @endif</p>
    @if($a->status === 'pending')<p class="muted">Your slot is held for 30 minutes while the deposit is paid. <a href="/book">Start again</a> if it expires.</p>@endif
    @if(in_array($a->status,['pending','booked','confirmed']))
      <form method="post" action="/book/{{ $a->ref }}/cancel" style="margin-top:14px">@csrf<input type="hidden" name="t" value="{{ $token }}"><button class="btn danger" data-confirm="Cancel this booking?">Cancel booking</button><span class="muted"> Free until {{ $cancelHours }} hours before.</span></form>
    @endif
    <p style="margin-top:18px"><a href="/book">Make another booking</a></p>
  </div>
</div></div>
@endsection
