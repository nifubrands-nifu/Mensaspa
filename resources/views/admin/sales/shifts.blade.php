@extends('layouts.admin')
@section('heading','Till shifts')
@section('content')
<div class="tablewrap"><table class="t"><thead><tr><th>Cashier</th><th>Opened</th><th>Closed</th><th class="r">Float</th><th class="r">Expected</th><th class="r">Counted</th><th class="r">Variance</th><th></th></tr></thead><tbody>
@foreach($shifts as $s)<tr><td>{{ $s->staff?->name }}</td><td>{{ $s->opened_at->format('d M H:i') }}</td><td>{!! $s->closed_at ? $s->closed_at->format('d M H:i') : '<span class="chip chip-ok">Open</span>' !!}</td><td class="r">{{ money($s->opening_float_cents) }}</td><td class="r">{{ $s->expected_cash_cents !== null ? money($s->expected_cash_cents) : '' }}</td><td class="r">{{ $s->counted_cash_cents !== null ? money($s->counted_cash_cents) : '' }}</td><td class="r" style="color:{{ ($s->variance_cents ?? 0) < 0 ? 'var(--bad)' : 'inherit' }}">{{ $s->variance_cents !== null ? money($s->variance_cents) : '' }}</td><td class="r"><a class="btn sm" href="{{ route('admin.shifts.show',$s) }}">Open</a></td></tr>@endforeach</tbody></table></div>
{{ $shifts->links() }}
@endsection
