@extends('layouts.admin')
@section('heading','Commission')
@section('actions')<a class="btn" href="{{ route('admin.reports.show','commissions') }}">Commission report</a>@endsection
@section('content')
<form class="toolbar" method="get"><input type="date" name="from" value="{{ $from->toDateString() }}" style="width:auto"><input type="date" name="to" value="{{ $to->toDateString() }}" style="width:auto">
<select name="staff" style="width:auto"><option value="">Everyone</option>@foreach($staff as $s)<option value="{{ $s->id }}" {{ $sel == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select>
<select name="status" style="width:auto"><option value="">Any status</option><option value="pending" {{ $status==='pending'?'selected':'' }}>Not yet paid</option><option value="paid" {{ $status==='paid'?'selected':'' }}>Paid</option></select><button class="btn sm navy">Show</button></form>
<div class="tablewrap" style="margin-bottom:20px"><table class="t"><thead><tr><th>Staff</th><th class="r">Services</th><th class="r">Products</th><th class="r">Service charge</th><th class="r">Tips</th><th class="r">Total</th><th class="r">Not yet paid</th></tr></thead><tbody>
@foreach($summary as $s)<tr><td>{{ $s['staff'] }}</td><td class="r">{{ money($s['service']) }}</td><td class="r">{{ money($s['product']) }}</td><td class="r">{{ money($s['service_charge']) }}</td><td class="r">{{ money($s['tips']) }}</td><td class="r"><b>{{ money($s['total']) }}</b></td><td class="r">{{ money($s['unpaid']) }}</td></tr>@endforeach</tbody></table></div>
<h3 style="margin-bottom:10px">Every line</h3>
<div class="tablewrap"><table class="t"><thead><tr><th>When</th><th>Staff</th><th>Sale</th><th>Kind</th><th>For</th><th class="r">Base</th><th>Rate</th><th class="r">Earned</th><th>Status</th></tr></thead><tbody>
@foreach($rows as $c)<tr><td>{{ $c->earned_at->format('d M H:i') }}</td><td>{{ $c->staff?->name }}</td><td>@if($c->order)<a href="{{ route('admin.sales.show',$c->order) }}">{{ $c->order->number }}</a>@endif</td><td>{{ str_replace('_',' ',$c->kind) }}</td><td>{{ $c->item?->name ?? $c->note }}</td><td class="r">{{ $c->base_cents ? money($c->base_cents) : '' }}</td><td>{{ $c->rate_type === 'percent' ? rtrim(rtrim(number_format($c->rate_value,2),'0'),'.').'%' : ($c->rate_type === 'fixed' ? 'fixed' : ($c->rate_type === 'share' ? 'share' : '')) }}</td><td class="r"><b>{{ money($c->amount_cents) }}</b></td><td><span class="chip {{ $c->status==='paid'?'chip-ok':'chip-warn' }}">{{ $c->status }}</span></td></tr>@endforeach</tbody></table></div>
{{ $rows->links() }}
@endsection
