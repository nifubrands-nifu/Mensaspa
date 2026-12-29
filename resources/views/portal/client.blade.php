@extends('layouts.staff')
@section('heading',$c->name)
@section('content')
<div class="card tight"><div class="muted">{{ $c->phone }} {{ $c->email }}</div>@if($c->tier)<span class="chip">{{ $c->tier->name }}</span>@endif <span class="muted">{{ $c->visits }} visits in all</span>
@if($canMsg && $contact)<div style="margin-top:10px"><a class="btn primary block" href="{{ route('staff.thread',$contact) }}">Message {{ explode(' ',$c->name)[0] }}</a></div>@endif</div>
<div class="card tight"><b>Health notes and preferences</b><p style="white-space:pre-wrap;margin:6px 0">{{ $c->notes ?: 'None.' }}</p>
<form method="post" action="{{ route('staff.client.note',$c) }}">@csrf<label class="f"><span>Add a treatment note</span><textarea name="note" rows="2" required></textarea></label><button class="btn sm">Save note</button></form></div>
@if($next->count())<div class="card tight"><b>Booked with you</b>@foreach($next as $n)<div>{{ $n->starts_at->format('D j M, H:i') }} · {{ $n->name }}</div>@endforeach</div>@endif
<div class="card tight"><b>Your visits</b>@forelse($hist as $h)<div class="row between"><span>{{ $h->order?->closed_at?->format('d M Y') }} · {{ $h->name }}</span></div>@empty<div class="muted">None completed yet.</div>@endforelse</div>
@endsection
