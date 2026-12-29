@extends('layouts.admin')
@section('heading','Dashboard')
@section('content')
<div class="stats">
  <div class="stat"><div class="label">Sales today</div><div class="v">{{ money($today['sales_cents']) }}</div><div class="s">{{ $today['orders'] }} sales · average {{ money($today['avg_cents']) }}</div></div>
  <div class="stat"><div class="label">Appointments today</div><div class="v">{{ $today['appointments'] }}</div><div class="s">{{ $today['online'] }} online · {{ $today['no_shows'] }} no-shows</div></div>
  <div class="stat"><div class="label">Sales this month</div><div class="v">{{ money($month['sales_cents']) }}</div><div class="s">{{ $month['orders'] }} sales · tips {{ money($month['tips_cents']) }}</div></div>
  <div class="stat"><div class="label">New clients this month</div><div class="v">{{ $month['new_clients'] }}</div><div class="s">{{ $openTickets }} open ticket(s) now</div></div>
</div>
<div class="cols">
  <div>
    <div class="card" style="margin-bottom:18px"><h3>Sales, last 14 days</h3>
      <div class="bars" style="margin-bottom:26px">@foreach($days as $d)<div class="{{ $loop->last ? 'today' : '' }}" style="height:{{ max(2, round($d['cents'] / $maxDay * 100)) }}%" title="{{ $d['label'] }}: {{ money($d['cents']) }}"><span>{{ $d['short'] }}</span></div>@endforeach</div></div>
    <div class="card"><h3>Top treatments this month</h3>
      <table class="t"><tbody>@forelse($topServices as $s)<tr><td>{{ $s['name'] }}</td><td>{{ $s['qty'] }}×</td><td class="r">{{ money($s['cents']) }}</td></tr>@empty<tr><td class="muted">No sales yet this month.</td></tr>@endforelse</tbody></table></div>
  </div>
  <div>
    @if($pendingBookings || $pendingExpenses || $draftPayouts)
    <div class="card" style="margin-bottom:18px"><h3>Needs you</h3>
      @if($pendingBookings)<div><a href="/pos/appointments">{{ $pendingBookings }} online booking(s) waiting for a deposit</a></div>@endif
      @if($pendingExpenses)<div><a href="{{ route('admin.resource.index','expenses') }}?status=pending">{{ $pendingExpenses }} expense(s) to approve</a></div>@endif
      @if($draftPayouts)<div><a href="{{ route('admin.payouts') }}">{{ $draftPayouts }} payout(s) to pay</a></div>@endif</div>
    @endif
    <div class="card" style="margin-bottom:18px"><h3>Next bookings today</h3>@forelse($upcoming as $a)<div style="padding:6px 0;border-bottom:1px solid var(--line)"><b>{{ $a->starts_at->format('H:i') }}</b> {{ $a->customer_name }}<div class="muted">{{ $a->items->pluck('name')->implode(', ') }} · {{ $a->items->first()?->staff?->name }}</div></div>@empty<div class="muted">Nothing more today.</div>@endforelse</div>
    <div class="card" style="margin-bottom:18px"><h3>Till shifts open</h3>@forelse($openShifts as $s)<div><a href="{{ route('admin.shifts.show',$s) }}">{{ $s->staff?->name }}</a> since {{ $s->opened_at->format('H:i') }}</div>@empty<div class="muted">None.</div>@endforelse</div>
    <div class="card" style="margin-bottom:18px"><h3>Running low</h3>@forelse($low as $p)<div class="row between"><a href="{{ route('admin.inventory.show',$p) }}">{{ $p->name }}</a><span class="chip chip-warn">{{ $p->stock_qty + 0 }} {{ $p->unit }}</span></div>@empty<div class="muted">Stock is fine.</div>@endforelse</div>
    @if($birthdays->count())<div class="card"><h3>Birthdays today</h3>@foreach($birthdays as $c)<div>{{ $c->name }} {{ $c->phone }}</div>@endforeach</div>@endif
  </div>
</div>
@endsection
