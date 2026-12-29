@extends('layouts.admin')
@section('heading','Staff payouts')
@section('actions')<a class="btn" href="{{ route('admin.adjustments') }}">Bonuses and advances</a>@perm('wages.settle')<a class="btn" href="{{ route('admin.payouts.bank') }}">Bank file (approved)</a>@endperm<a class="btn" href="{{ route('admin.reports.show','statutory') }}">Statutory returns</a>@endsection
@section('content')
<div class="pcard"><header><h3>1. Prepare payouts</h3></header>
<form method="get" class="toolbar"><span class="muted">Period</span><input type="date" name="from" value="{{ $from->toDateString() }}" style="width:auto"><input type="date" name="to" value="{{ $to->toDateString() }}" style="width:auto"><button class="btn sm navy">Preview</button></form>
<form method="post">@csrf<input type="hidden" name="from" value="{{ $from->toDateString() }}"><input type="hidden" name="to" value="{{ $to->toDateString() }}">
<div class="tablewrap"><table class="t"><thead><tr><th></th><th>Staff</th><th>Pay</th><th class="r">Hours</th><th class="r">Gross</th><th class="r">PAYE</th><th class="r">NSSF</th><th class="r">SHIF</th><th class="r">Housing</th><th class="r">Advances</th><th class="r">Net</th></tr></thead><tbody>
@foreach($preview as $p)<tr><td><input type="checkbox" name="staff_id[]" value="{{ $p['staff']->id }}" {{ $p['net_cents'] > 0 ? 'checked' : '' }}></td><td>{{ $p['staff']->name }}@if($p['staff']->statutory_enabled)<div class="muted">statutory</div>@endif</td><td>{{ str_replace('_',' + ',$p['staff']->pay_type) }}</td><td class="r">{{ $p['hours_worked'] }}</td><td class="r">{{ money($p['gross_cents']) }}</td><td class="r">{{ $p['paye_cents'] ? money($p['paye_cents']) : '' }}</td><td class="r">{{ $p['nssf_cents'] ? money($p['nssf_cents']) : '' }}</td><td class="r">{{ $p['shif_cents'] ? money($p['shif_cents']) : '' }}</td><td class="r">{{ $p['ahl_cents'] ? money($p['ahl_cents']) : '' }}</td><td class="r">{{ $p['deduction_cents'] ? money($p['deduction_cents']) : '' }}</td><td class="r"><b>{{ money($p['net_cents']) }}</b></td></tr>@endforeach</tbody></table></div>
<p class="muted">Gross = salary or hourly pay + commission + tips + service charge + bonuses. Unpaid commission from earlier periods is included. PAYE, NSSF, SHIF and the housing levy only apply to staff marked as employees, when statutory deductions are switched on in Settings.</p>
<label class="f" style="max-width:420px"><span>Note</span><input name="notes" placeholder="e.g. November payroll"></label>
<button class="btn primary lg">Create payouts for the ticked staff</button></form></div>

<h3 style="margin:22px 0 10px">2. Approve and pay</h3>
<form method="post" action="/admin/payouts/bulk">@csrf
<div class="tablewrap"><table class="t"><thead><tr><th></th><th>Ref</th><th>Staff</th><th>Period</th><th class="r">Net</th><th>Status</th><th>Payment</th><th></th></tr></thead><tbody>
@forelse($payouts as $p)@php $last = $p->payments->first(); @endphp
<tr><td>@if(in_array($p->status,['draft','approved']))<input type="checkbox" name="ids[]" value="{{ $p->id }}">@endif</td><td class="mono">{{ $p->ref }}</td><td>{{ $p->staff?->name }}</td><td>{{ $p->period_start->format('d M') }} – {{ $p->period_end->format('d M Y') }}</td><td class="r">{{ money($p->net_cents) }}</td>
<td><span class="chip {{ ['draft'=>'chip-warn','approved'=>'chip-blue','paid'=>'chip-ok','void'=>'chip-off'][$p->status] ?? '' }}">{{ $p->status }}</span></td>
<td>@if($last)<span class="chip {{ ['succeeded'=>'chip-ok','pending'=>'chip-warn','timeout'=>'chip-bad','failed'=>'chip-bad'][$last->status] }}">M-Pesa {{ $last->status }}</span>@elseif($p->status==='paid'){{ strtoupper($p->method) }}@endif</td>
<td class="r"><a class="btn sm" href="{{ route('admin.payouts.show',$p) }}">Open</a></td></tr>@empty<tr><td colspan="8" class="empty">No payouts yet.</td></tr>@endforelse</tbody></table></div>
<div class="row" style="margin-top:12px"><button class="btn navy" name="action" value="approve">Approve ticked</button>@perm('wages.settle')<button class="btn green" name="action" value="mpesa" {{ $b2c ? '' : 'disabled title=M-Pesa B2C is not set up' }} data-confirm="Send the ticked approved payouts to staff by M-Pesa now?">Pay ticked by M-Pesa (B2C)</button>@endperm</div></form>
{{ $payouts->links() }}
@endsection
