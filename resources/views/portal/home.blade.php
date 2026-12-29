@extends('layouts.staff')
@section('content')
@php $a = $open; @endphp
<div class="card tight" id="clockCard">
  <div class="row between"><div><div class="eyebrow">Today</div><b id="clockState">@if($a){{ $a->break_started_at ? 'On a break' : 'Clocked in since '.$a->clock_in_at->format('H:i') }}@else Not clocked in @endif</b>@if($a && $a->late_minutes)<div class="err">Late by {{ $a->late_minutes }} min</div>@endif</div><div class="right"><div class="display" style="font-size:28px" id="hoursToday">{{ $hours['today'] }} h</div><div class="muted">of {{ round($scheduled,1) }} h scheduled</div></div></div>
  <div style="margin-top:12px"><button class="bigclock {{ $a ? 'out' : 'in' }}" id="clockBtn">{{ $a ? 'Clock out' : 'Clock in' }}</button>@if($a)<button class="btn block" id="breakBtn" style="margin-top:8px">{{ $a->break_started_at ? 'End break' : 'Start a break' }}</button>@endif</div>
  <div class="muted" style="margin-top:8px">This week {{ $hours['week'] }} h · this month {{ $hours['month'] }} h</div>
</div>
@if($running)
<div class="card tight" style="border:2px solid var(--navy-900)"><div class="eyebrow">Treatment running</div><b>{{ $running->service?->name }}</b> · {{ $running->order?->customer?->name ?? 'Guest' }}<div class="muted">{{ $running->room?->name }}</div>
<div class="display timer" data-end="{{ $running->planned_end_at->toIso8601String() }}" style="font-size:44px;color:var(--navy-900)">⏱ <b>--:--</b></div>
<div class="row" style="margin-top:8px"><button class="btn danger" data-stop="{{ $running->id }}">Stop</button>@perm('sessions.extend')<button class="btn" data-ext="{{ $running->id }}">+15 min</button>@else<button class="btn" data-req="{{ $running->id }}">Ask for +15 min</button>@endperm</div></div>
@endif
@if(auth()->user()->hasPerm('my.earnings'))<div class="stats" style="grid-template-columns:1fr 1fr"><div class="stat"><div class="label">Earned today</div><div class="v">{{ money($earnedToday) }}</div></div><div class="stat"><div class="label">Bookings today</div><div class="v">{{ $today->count() }}</div></div></div>@endif
<h3 class="display" style="margin:14px 0 8px">Today's bookings</h3>
@forelse($today as $i)<div class="card tight"><div class="row between"><b>{{ $i->starts_at->format('H:i') }} – {{ $i->ends_at->format('H:i') }}</b><span class="chip">{{ str_replace('_',' ',$i->appointment->status) }}</span></div><div>{{ $i->appointment->customer_name }}</div><div class="muted">{{ $i->name }}@if($i->room) · {{ $i->room->name }}@endif</div>
@if($i->appointment->customer?->notes)<div class="flash bad" style="margin:8px 0 0;padding:8px 10px;font-size:13px"><b>Client notes:</b> {{ $i->appointment->customer->notes }}</div>@endif
@if(auth()->user()->hasPerm('sessions.run') && in_array($i->appointment->status,['booked','confirmed','checked_in']) && !$running)<button class="btn green block" style="margin-top:10px" data-go="{{ $i->appointment_id }}" data-room="{{ $i->room_id }}">▶ Start treatment</button>@endif</div>@empty<div class="empty">Nothing booked for you today.</div>@endforelse
@endsection
@push('scripts')
<script>
const act=async a=>{try{await api('POST','/api/staff/clock',{action:a});location.reload()}catch(e){}};
document.getElementById('clockBtn').onclick=()=>act(@json($a ? 'out' : 'in'));
document.getElementById('breakBtn')?.addEventListener('click',()=>act(@json($a && $a->break_started_at ? 'resume' : 'break')));
const fmt=s=>{const a=Math.abs(s);return (s<0?'+':'')+Math.floor(a/60)+':'+String(a%60).padStart(2,'0')};
setInterval(()=>document.querySelectorAll('.timer').forEach(el=>{el.querySelector('b').textContent=fmt(Math.round((Date.parse(el.dataset.end)-Date.now())/1000))}),1000);
document.addEventListener('click',async e=>{const b=e.target.closest('[data-stop],[data-ext],[data-req],[data-go]');if(!b)return;
 try{if(b.dataset.stop)await api('POST','/api/sessions/'+b.dataset.stop+'/stop');
  if(b.dataset.ext){try{await api('POST','/api/sessions/'+b.dataset.ext+'/extend',{steps:1},{quiet:true});toast('Time added.','ok')}catch(er){toast(er.message,'bad');return}}
  if(b.dataset.req){await api('POST','/api/sessions/'+b.dataset.req+'/request',{steps:1});toast('Asked the front desk.','ok');return}
  if(b.dataset.go){await api('POST','/api/sessions/start-appointment/'+b.dataset.go,{room_id:b.dataset.room||null})}
  location.reload()}catch(er){}});
</script>@endpush
