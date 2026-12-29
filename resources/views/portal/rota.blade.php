@extends('layouts.staff')
@section('heading','My rota')
@section('content')
<div class="row between" style="margin-bottom:10px"><a class="btn sm" href="?week={{ $start->copy()->subWeek()->toDateString() }}">‹</a><b>{{ $start->format('j M') }} – {{ $start->copy()->addDays(6)->format('j M') }}</b><a class="btn sm" href="?week={{ $start->copy()->addWeek()->toDateString() }}">›</a></div>
<div class="muted" style="margin-bottom:8px">Hours worked this week: <b>{{ $weekHours }}</b></div>
@foreach($days as $d)<div class="card tight" style="{{ $d['date']->isToday() ? 'border:2px solid var(--pink)' : '' }}"><div class="row between"><b>{{ $d['date']->format('D j') }}</b><span class="muted">{{ $d['bookings'] }} booking(s)</span></div>
@if($d['off'])<span class="chip chip-bad">{{ $d['off']->type }}</span> {{ $d['off']->reason }}@else<div>@forelse($d['windows'] as $w){{ $w[0]->format('H:i') }}–{{ $w[1]->format('H:i') }} @empty<span class="muted">Day off</span>@endforelse</div>@endif
@if($d['worked'])<div class="muted">Worked {{ $d['worked'] }} h @if($d['late'])· <span class="err">late {{ $d['late'] }} min</span>@endif</div>@endif</div>@endforeach
@if($team->count())<h3 class="display" style="margin:18px 0 8px">Team this week</h3><div class="tablewrap"><table class="t" style="font-size:12px"><thead><tr><th></th>@foreach($days as $d)<th>{{ $d['date']->format('D') }}</th>@endforeach</tr></thead><tbody>@foreach($team as $m)<tr><td>{{ explode(' ',$m['staff']->name)[0] }}</td>@foreach($m['days'] as $h)<td>{{ $h ?: '·' }}</td>@endforeach</tr>@endforeach</tbody></table></div>@endif
@endsection
