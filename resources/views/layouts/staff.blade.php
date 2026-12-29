@extends('layouts.base')
@section('bodyclass','portal-body')
@section('body')
@php
  $u = auth()->user();
  $tabs = [
    ['staff.home','Home','M3 11l9-8 9 8v10H3z', null],
    ['staff.schedule','Schedule','M3 5h18v16H3zM3 10h18M8 3v4M16 3v4', 'appointments.view'],
    ['staff.rota','Rota','M12 3a9 9 0 100 18 9 9 0 000-18zM12 7v5l3 2', null],
    ['staff.earnings','Earnings','M3 17l6-6 4 4 8-9', 'my.earnings'],
    ['staff.more','More','M5 12h.01M12 12h.01M19 12h.01', null],
  ];
@endphp
<div class="portal">
  <div class="portal__top"><div><div class="eyebrow" style="color:var(--sage-500)">{{ now()->format('D j M') }}</div><b class="display" style="font-size:19px">@yield('heading','Hello, '.explode(' ',$u->name)[0])</b></div><img src="/brand/mark-light.png" style="height:34px" alt=""></div>
  <div class="portal__body">
    @if(session('status'))<div class="flash ok">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="flash bad">{{ $errors->first() }}</div>@endif
    @yield('content')
  </div>
  <nav class="portal__nav">@foreach($tabs as [$r,$l,$d,$perm])@if(!$perm || $u->hasPerm($perm))<a href="{{ route($r) }}" class="{{ request()->routeIs($r) ? 'on' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="{{ $d }}"/></svg>{{ $l }}</a>@endif @endforeach</nav>
</div>
@endsection
