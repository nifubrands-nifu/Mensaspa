@extends('layouts.staff')
@section('heading','My sessions')
@section('content')
<div class="row" style="margin-bottom:12px"><a class="btn {{ $tab==='upcoming'?'navy':'' }}" href="?tab=upcoming">Upcoming</a><a class="btn {{ $tab==='past'?'navy':'' }}" href="?tab=past">Previous</a></div>
@forelse($items as $day => $list)<div class="eyebrow" style="margin:14px 0 6px">{{ \Carbon\Carbon::parse($day)->format('l j F') }}</div>
@foreach($list as $i)@php $ln = $lines[$i->id] ?? null; $e = $ln ? ($earned[$ln->id] ?? collect())->sum('amount_cents') : 0; @endphp
<div class="card tight"><div class="row between"><b>{{ $i->starts_at->format('H:i') }}–{{ $i->ends_at->format('H:i') }}</b><span class="chip {{ $i->appointment->status==='completed'?'chip-ok':'' }}">{{ str_replace('_',' ',$i->appointment->status) }}</span></div>
<div>{{ $i->appointment->customer_name }}</div><div class="muted">{{ $i->name }} · {{ $i->duration_min }} min@if($i->room) · {{ $i->room->name }}{{ $i->room->section ? ' ('.$i->room->section->name.')' : '' }}@endif</div>
@if($tab==='upcoming' && $i->appointment->customer?->notes)<div class="flash bad" style="margin:8px 0 0;padding:8px 10px;font-size:13px">{{ $i->appointment->customer->notes }}</div>@endif
@if($tab==='past' && auth()->user()->hasPerm('my.earnings') && $e)<div class="muted">Earned {{ money($e) }}</div>@endif
@if($tab==='upcoming' && $canRun && $i->starts_at->isToday() && in_array($i->appointment->status,['booked','confirmed','checked_in']))<button class="btn green block" style="margin-top:8px" data-go="{{ $i->appointment_id }}" data-room="{{ $i->room_id }}">▶ Start treatment</button>@endif</div>@endforeach @empty<div class="empty">{{ $tab==='past' ? 'No previous sessions in the last 45 days.' : 'Nothing booked for you in the next two weeks.' }}</div>@endforelse
@endsection
@push('scripts')<script>document.addEventListener('click',async e=>{const b=e.target.closest('[data-go]');if(!b)return;try{await api('POST','/api/sessions/start-appointment/'+b.dataset.go,{room_id:b.dataset.room||null});location.href='{{ route('staff.home') }}'}catch(er){}})</script>@endpush
