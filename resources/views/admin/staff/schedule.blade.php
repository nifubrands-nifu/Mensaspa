@extends('layouts.admin')
@section('heading', $s->name.': weekly hours')
@section('actions')<a class="btn" href="{{ route('admin.resource.index','staff') }}">Back to staff</a>@endsection
@section('content')
<div class="cols"><div>
<form method="post" class="card">@csrf
  <p class="muted">Set up to two ranges a day (for a split shift). Leave a day empty for a day off. If nothing is set at all, the business opening hours apply to this person.</p>
  <div class="sched-grid">
  @foreach($days as $d => $name)
    @php $r = ($rows[$d] ?? collect())->values(); @endphp
    <b>{{ $name }}</b>
    <div class="row"><input type="time" name="d{{$d}}_1_from" value="{{ isset($r[0]) ? substr($r[0]->starts_at,0,5) : '' }}" style="width:auto"> to <input type="time" name="d{{$d}}_1_to" value="{{ isset($r[0]) ? substr($r[0]->ends_at,0,5) : '' }}" style="width:auto"></div>
    <div class="row"><input type="time" name="d{{$d}}_2_from" value="{{ isset($r[1]) ? substr($r[1]->starts_at,0,5) : '' }}" style="width:auto"> to <input type="time" name="d{{$d}}_2_to" value="{{ isset($r[1]) ? substr($r[1]->ends_at,0,5) : '' }}" style="width:auto"></div>
  @endforeach
  </div><button class="btn primary lg" style="margin-top:16px">Save weekly hours</button>
</form></div>
<div class="card"><h3>Time off and blocked time</h3>
  <form method="post" action="/admin/staff/{{ $s->id }}/time-off">@csrf
    <div class="grid2"><label class="f"><span>From</span><input type="datetime-local" name="starts_at" required></label><label class="f"><span>To</span><input type="datetime-local" name="ends_at" required></label></div>
    <div class="grid2"><label class="f"><span>Type</span><select name="type"><option value="leave">Leave</option><option value="sick">Sick</option><option value="training">Training</option><option value="blocked">Blocked</option></select></label><label class="f"><span>Note</span><input name="reason"></label></div>
    <button class="btn">Add</button></form>
  <h4 style="margin-top:18px">Coming up</h4>
  @forelse($timeOff as $t)<div class="row between" style="padding:6px 0;border-bottom:1px solid var(--line)"><span>{{ $t->starts_at->format('d M H:i') }} → {{ $t->ends_at->format('d M H:i') }} <span class="chip">{{ $t->type }}</span> {{ $t->reason }}</span>
    <form method="post" action="/admin/staff/time-off/{{ $t->id }}">@csrf @method('DELETE')<button class="btn sm danger">×</button></form></div>@empty<div class="muted">None.</div>@endforelse
</div></div>
@endsection
