@extends('layouts.staff')
@section('heading','My ratings')
@section('content')
<div class="stats" style="grid-template-columns:1fr 1fr"><div class="stat"><div class="label">Average</div><div class="v">{{ $avg ? $avg.' ★' : '-' }}</div></div><div class="stat"><div class="label">Ratings</div><div class="v">{{ $items->count() }}</div></div></div>
<div class="card tight">@foreach($dist as $r=>$n)<div class="row between"><span>{{ $r }} ★</span><div style="flex:1;margin:0 10px;height:8px;background:var(--cream-100);border-radius:4px"><i style="display:block;height:100%;width:{{ $items->count() ? round($n*100/$items->count()) : 0 }}%;background:#F5B800;border-radius:4px"></i></div><span>{{ $n }}</span></div>@endforeach</div>
@foreach($items->filter(fn($i)=>$i->comment) as $i)<div class="card tight"><b>{{ $i->rating }} ★</b> <span class="muted">{{ $i->feedback?->submitted_at?->format('d M') }}</span><p style="margin:4px 0 0">“{{ $i->comment }}”</p></div>@endforeach
@endsection
