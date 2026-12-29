@extends('layouts.admin')
@section('heading','Staff rota')
@section('actions')<a class="btn sm" href="?week={{ $start->copy()->subWeek()->toDateString() }}">‹ Previous</a><a class="btn sm" href="?">This week</a><a class="btn sm" href="?week={{ $start->copy()->addWeek()->toDateString() }}">Next ›</a>@endsection
@section('content')
<p class="muted">Hours come from each person's weekly schedule; pink means time off. Set hours under Staff › Schedule. Green dot: clocked in right now.</p>
<div class="tablewrap"><table class="t"><thead><tr><th>Therapist</th>@foreach($days as $d)<th>{{ $d->format('D j') }}</th>@endforeach</tr></thead><tbody>
@foreach($grid as $g)<tr><td><b>{{ $g['staff']->name }}</b> @if($g['clocked_in'])<span class="chip chip-ok">in</span>@endif <a href="{{ route('admin.staff.schedule',$g['staff']->id) }}" class="muted">edit</a></td>
@foreach($g['days'] as $d)<td style="{{ $d['off'] ? 'background:#fde7ea' : '' }}">{!! $d['off'] ? '<span class="chip chip-bad">'.e($d['off']).'</span>' : ($d['hours'] ?: '<span class="muted">off</span>') !!}</td>@endforeach</tr>@endforeach</tbody></table></div>
@endsection
