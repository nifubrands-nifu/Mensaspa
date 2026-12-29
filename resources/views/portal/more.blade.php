@extends('layouts.staff')
@section('heading','More')
@section('content')
@php $u = auth()->user(); @endphp
<div class="card tight">@foreach([['staff.clients','My clients','clients.served'],['staff.messages','Messages','comms.send_served|comms.send'],['staff.feedback','My ratings','feedback.own'],['staff.leaderboard','Leaderboard','leaderboard.view']] as [$r,$l,$p])@php $ok = collect(explode('|',$p))->contains(fn($x)=>$u->hasPerm($x)); @endphp @if($ok)<a href="{{ route($r) }}" class="row between" style="padding:12px 0;border-bottom:1px solid var(--line);text-decoration:none;color:inherit"><b>{{ $l }}</b><span>›</span></a>@endif @endforeach
<a href="/clock" class="row between" style="padding:12px 0;text-decoration:none;color:inherit"><b>Clock screen</b><span>›</span></a></div>
<div class="card tight"><b>{{ $u->name }}</b><div class="muted">{{ $u->roleLabel() }}</div></div>
<form method="post" action="/logout">@csrf<button class="btn block">Sign out</button></form>
@endsection
