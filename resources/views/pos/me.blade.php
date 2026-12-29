@extends('layouts.pos')
@section('title','My page')
@section('content')
<div class="pos-body">
  <div class="row between" style="margin-bottom:16px"><h1 class="display">My page</h1><a class="btn" href="/pos">Menu</a></div>
  <div class="stats">
    <div class="stat"><div class="label">Earned today</div><div class="v">{{ money($earnings['today']) }}</div></div>
    <div class="stat"><div class="label">Not yet paid out</div><div class="v">{{ money($unpaid) }}</div><div class="s">Commission, tips and service charge</div></div>
    <div class="stat"><div class="label">Hours today</div><div class="v">{{ $hoursToday }}</div></div>
    <div class="stat"><div class="label">Hours this month</div><div class="v">{{ $hoursMonth }}</div></div>
  </div>
  <div class="cols">
    <div class="card"><h3>This month</h3>
      <dl class="kv"><dt>Service commission</dt><dd>{{ money($earnings['service']) }}</dd><dt>Product commission</dt><dd>{{ money($earnings['product']) }}</dd><dt>Tips</dt><dd>{{ money($earnings['tips']) }}</dd><dt>Service charge share</dt><dd>{{ money($earnings['service_charge']) }}</dd></dl>
      <h3 style="margin-top:18px">Latest earnings</h3>
      <div class="tablewrap"><table class="t"><tbody>@forelse($recent as $c)<tr><td>{{ $c->earned_at->format('d M H:i') }}</td><td>{{ ucfirst(str_replace('_',' ',$c->kind)) }}</td><td>{{ $c->order?->number }}</td><td class="r">{{ money($c->amount_cents) }}</td></tr>@empty<tr><td class="muted">Nothing yet.</td></tr>@endforelse</tbody></table></div>
    </div>
    <div>
      <div class="card" style="margin-bottom:16px"><h3>My next bookings</h3>@forelse($upcoming as $i)<div style="padding:8px 0;border-bottom:1px solid var(--line)"><b>{{ $i->starts_at->format('D H:i') }}</b> {{ $i->appointment->customer_name }}<div class="muted">{{ $i->name }}</div></div>@empty<div class="muted">No bookings coming up.</div>@endforelse</div>
      <div class="card" style="margin-bottom:16px"><h3>My product use, last 30 days</h3>@forelse($myUsage as $r)<div class="row between" style="padding:5px 0"><span>{{ $r['product'] }} <span class="muted">({{ $r['treatments'] }} treatments)</span></span><span>{{ $r['avg'] }} {{ $r['unit'] }} <span class="muted">usual {{ $r['std'] }}</span></span></div>@empty<div class="muted">Nothing recorded yet.</div>@endforelse</div>
      <div class="card"><h3>Recent payouts</h3>@forelse($payouts as $p)<div class="row between" style="padding:6px 0"><span>{{ $p->paid_at->format('d M Y') }}</span><b>{{ money($p->net_cents) }}</b></div>@empty<div class="muted">None yet.</div>@endforelse</div>
    </div>
  </div>
</div>
@endsection
