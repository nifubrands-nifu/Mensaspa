@extends('layouts.base')
@section('title','Display')
@section('bodyclass','display-body')
@section('body')
<div style="min-height:100vh;background:var(--navy-950);color:#fff;padding:26px">
  <div class="row between" style="margin-bottom:12px"><img src="/brand/logo-horizontal-dark.png" style="height:38px" alt=""><div class="display" id="clock" style="font-size:30px"></div></div>
  @if($what === 'leaderboard')<div id="lb" data-dark="1"></div>@else<div id="board" class="board" style="color:var(--ink-900)"></div>@endif
</div>
@endsection
@push('scripts')
<script>setInterval(()=>document.getElementById('clock').textContent=new Date().toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'}),1000);</script>
@if($what === 'leaderboard')<script>window.LB={url:'/display/data/leaderboard',rotate:true,dark:true};</script><script src="/js/leaderboard.js"></script>
@else<script>window.LIVE={url:'/display/data/rooms',readonly:true};</script><script src="/js/live.js"></script>@endif
@endpush
