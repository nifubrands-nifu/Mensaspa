@extends('layouts.base')
@section('title','Book online')
@section('body')
<div class="pub" style="--brand:{{ $brandColor }}"><div class="pub__wrap">
  <header><img src="{{ branding_asset_url($logo) ?: '/brand/logo-horizontal-dark.png' }}" alt="{{ $spaName }}"><span id="bizPhone"></span></header>
  @if(!$enabled)
    <div class="card"><h2 class="display">Online booking is closed</h2><p>Please call us to book your visit.</p></div>
  @else
  @if($termsEnabled && $terms)<div class="card" style="margin-bottom:14px"><h3>Booking terms &amp; conditions</h3><div style="white-space:pre-line">{{ $terms }}</div><label class="check"><input id="termsAccept" type="checkbox"> I agree to these booking terms</label></div>@endif
  @if($depositRequired)<p class="muted">A downpayment is required to secure your reservation.</p>@endif
  <div class="steps" id="steps"><i class="on"></i><i></i><i></i><i></i></div>
  <div class="card" id="stage"><div class="empty">Loading...</div></div>
  @endif
</div></div>
@endsection
@push('scripts')
@if($enabled)<script src="/js/booking.js"></script>@endif
@endpush
