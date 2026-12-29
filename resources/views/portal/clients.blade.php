@extends('layouts.staff')
@section('heading','My clients')
@section('content')
<form method="get" style="margin-bottom:12px"><input type="search" name="q" value="{{ $term }}" placeholder="Search a name or number"></form>
@forelse($clients as $c)<a href="{{ route('staff.client',$c) }}" style="text-decoration:none;color:inherit"><div class="card tight row between"><div><b>{{ $c->name }}</b><div class="muted">{{ $visits[$c->id]['n'] ?? 0 }} visit(s) with you{{ isset($visits[$c->id]) && $visits[$c->id]['last'] ? ' · last '.$visits[$c->id]['last']->format('d M') : '' }}</div></div>@if($c->tier)<span class="chip">{{ $c->tier->name }}</span>@endif</div></a>@empty<div class="empty">No clients yet.</div>@endforelse
@endsection
