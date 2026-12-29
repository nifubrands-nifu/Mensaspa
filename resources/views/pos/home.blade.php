@extends('layouts.pos')
@section('title','Menu')
@section('content')
@php $u = auth()->user(); @endphp
<div class="pos-body">
  <div class="row between" style="margin-bottom:18px">
    <div><div class="eyebrow">{{ now()->format('l j F') }}</div><h1 class="display" style="font-size:30px">Hello, {{ explode(' ', $u->name)[0] }}</h1></div>
    <div class="row">
      @if($shift)<span class="chip chip-ok">Till open since {{ $shift->opened_at->format('H:i') }}</span>@else<span class="chip chip-off">No till shift open</span>@endif
      @if($clock)<span class="chip chip-blue">Clocked in {{ $clock->clock_in_at->format('H:i') }}</span>@else<span class="chip chip-off">Not clocked in</span>@endif
    </div>
  </div>
  <div class="home-grid">
    @perm('pos.sell')
    <a class="hbtn c2" href="/pos/sale"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg><div><b>New sale</b><br><small>Treatments and products</small></div></a>
    <a class="hbtn c3" href="/pos/tickets"><span class="badge">{{ $openCount }}</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h10"/></svg><div><b>Open tickets</b><br><small>Held and unpaid</small></div></a>
    @endperm
    @perm('appointments.view')
    <a class="hbtn c1" href="/pos/appointments"><span class="badge">{{ $today }}</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><div><b>Appointments</b><br><small>Today's book</small></div></a>
    @endperm
    @perm('sessions.run')
    <a class="hbtn c5" href="/pos/live"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 2h6"/></svg><div><b>Room board</b><br><small>Timers, rooms, extra time</small></div></a>
    @endperm
    @perm('customers.manage')
    <a class="hbtn c9" href="/pos/clients"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg><div><b>Clients</b><br><small>Find, add, loyalty</small></div></a>
    @endperm
    @perm('pos.sell')
    <a class="hbtn c4" href="/pos/shift"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/></svg><div><b>Till shift</b><br><small>Float, cash, close</small></div></a>
    @endperm
    <a class="hbtn c6" href="/me"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 17l6-6 4 4 8-9"/></svg><div><b>My page</b><br><small>Hours and earnings</small></div></a>
    <button class="hbtn c10" id="clockBtn" type="button"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><div><b>{{ $clock ? 'Clock out' : 'Clock in' }}</b><br><small>{{ $clock ? 'End my day' : 'Start my day' }}</small></div></button>
    @perm('reports.view')
    <a class="hbtn c8" href="/admin"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/></svg><div><b>Back office</b><br><small>Reports, staff, stock</small></div></a>
    @endperm
  </div>
</div>
@endsection
@push('scripts')
<script>
document.getElementById('clockBtn').onclick=async()=>{
  @if($clock)
  if(!await confirmBox('Clock out','Finish your day and clock out?','Clock out'))return;
  try{const r=await api('POST','/api/attendance/clock-out',{});toast('Clocked out. '+r.worked+' h worked.'+(r.open_tickets?' You still have '+r.open_tickets+' open ticket(s).':''),'ok');setTimeout(()=>location.reload(),900)}catch(e){}
  @else
  toast('Clock in with your PIN on the clock screen.');setTimeout(()=>location.href='/clock',700);
  @endif
};
</script>
@endpush
