@extends('layouts.base')
@section('title','Book online')
@section('body')
<div class="pub"><div class="pub__wrap">
  <header><img src="/brand/logo-horizontal-dark.png" alt="{{ $spaName }}"><span id="bizPhone"></span></header>
  @if(!$enabled)
    <div class="card"><h2 class="display">Online booking is closed</h2><p>Please call us to book your visit.</p></div>
  @else
  <div class="steps" id="steps"><i class="on"></i><i></i><i></i><i></i></div>
  <div class="card" id="stage"><div class="empty">Loading...</div></div>
  @endif
</div></div>
@endsection
@push('scripts')
@if($enabled)<script src="/js/booking.js"></script>@endif
@endpush
