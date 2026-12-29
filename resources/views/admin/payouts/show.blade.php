@extends('layouts.admin')
@section('heading','Payout '.$p->ref)
@section('actions')<button class="btn" onclick="window.print()">Print payslip</button><a class="btn" href="{{ route('admin.payouts') }}">All payouts</a>@endsection
@section('content')
<div class="cols"><div class="card"><h3>{{ $p->staff?->name }} · {{ $p->period_start->format('d M') }} – {{ $p->period_end->format('d M Y') }}</h3>
<dl class="kv"><dt>Hours worked</dt><dd>{{ $p->hours_worked }}</dd><dt>Salary</dt><dd>{{ money($p->base_cents) }}</dd><dt>Hourly pay</dt><dd>{{ money($p->hourly_cents) }}</dd><dt>Commission</dt><dd>{{ money($p->commission_cents) }}</dd><dt>Tips</dt><dd>{{ money($p->tips_cents) }}</dd><dt>Service charge share</dt><dd>{{ money($p->service_charge_cents) }}</dd><dt>Bonuses</dt><dd>{{ money($p->bonus_cents) }}</dd>
<dt><b>Gross pay</b></dt><dd>{{ money($p->gross_cents) }}</dd>
@if($p->statutory_applied)<dt>NSSF</dt><dd>−{{ money($p->nssf_cents) }}</dd><dt>SHIF</dt><dd>−{{ money($p->shif_cents) }}</dd><dt>Affordable housing levy</dt><dd>−{{ money($p->ahl_cents) }}</dd><dt>Taxable pay</dt><dd>{{ money($p->taxable_cents) }}</dd><dt>PAYE (after {{ money($p->relief_cents) }} relief)</dt><dd>−{{ money($p->paye_cents) }}</dd>@endif
<dt>Advances and deductions</dt><dd>−{{ money($p->deduction_cents) }}</dd><dt><b>Net pay</b></dt><dd style="font-size:20px">{{ money($p->net_cents) }}</dd></dl>
@if($p->statutory_applied)<p class="muted">Employer also pays: NSSF {{ money($p->employer_nssf_cents) }}, housing levy {{ money($p->employer_ahl_cents) }}, NITA {{ money($p->nita_cents) }}.</p>@endif
@if($p->notes)<p class="muted">{{ $p->notes }}</p>@endif
<h4 style="margin-top:18px">Made up of</h4><div class="tablewrap"><table class="t"><tbody>@foreach($p->commissions as $c)<tr><td>{{ $c->earned_at->format('d M') }}</td><td>{{ $c->order?->number }}</td><td>{{ str_replace('_',' ',$c->kind) }}</td><td class="r">{{ money($c->amount_cents) }}</td></tr>@endforeach @foreach($p->adjustments as $a)<tr><td>{{ $a->date->format('d M') }}</td><td colspan="2">{{ ucfirst($a->type) }}: {{ $a->reason }}</td><td class="r">{{ $a->type==='bonus' ? '' : '−' }}{{ money($a->amount_cents) }}</td></tr>@endforeach</tbody></table></div></div>
<div class="noprint">
<div class="card" style="margin-bottom:16px"><h3>Status: {{ $p->status }}</h3>
@if($p->status === 'draft')
  <p class="muted">Check the figures{{ setting('payroll_maker_checker') ? ' (a different person from the one who prepared it must approve)' : '' }}.</p>
  <form method="post" action="/admin/payouts/{{ $p->id }}/approve">@csrf<button class="btn navy lg block">Approve</button></form>
  <form method="post" action="/admin/payouts/{{ $p->id }}/void" style="margin-top:10px">@csrf<button class="btn danger block" data-confirm="Cancel this payout?">Cancel payout</button></form>
@elseif($p->status === 'approved')
  @perm('wages.settle')
  @php $busy = $p->payments->whereIn('status',['pending','timeout'])->isNotEmpty(); @endphp
  <form method="post" action="/admin/payouts/{{ $p->id }}/settle" style="margin-bottom:14px">@csrf<button class="btn green lg block" {{ ($b2c && !$busy) ? '' : 'disabled' }} data-confirm="Send {{ money(round($p->net_cents/100)*100) }} to {{ $p->staff?->name }} by M-Pesa now?">Pay {{ money(round($p->net_cents/100)*100) }} by M-Pesa</button></form>
  @if(!$b2c)<p class="muted">M-Pesa B2C is not set up (Payments > M-Pesa).</p>@endif
  <details><summary class="linkbtn">Paid another way</summary><form method="post" action="/admin/payouts/{{ $p->id }}/pay" style="margin-top:10px">@csrf
  <label class="f"><span>Paid by</span><select name="method"><option value="bank">Bank transfer</option><option value="mpesa">M-Pesa (sent by hand)</option><option value="cash">Cash</option></select></label>
  <label class="f"><span>Reference</span><input name="reference"></label><label class="check"><input type="checkbox" name="from_till" value="1"> Cash taken from my open till shift</label><button class="btn block">Mark as paid</button></form></details>
  @endperm
  @if(!$busy)<form method="post" action="/admin/payouts/{{ $p->id }}/void" style="margin-top:10px">@csrf<button class="btn danger block" data-confirm="Cancel this payout?">Cancel payout</button></form>@endif
@elseif($p->status === 'paid')<p>Paid {{ $p->paid_at?->format('d M Y H:i') }} by {{ $p->method }} {{ $p->reference }}.</p>@endif</div>
@if($p->payments->count())<div class="card"><h3>M-Pesa attempts</h3>
@foreach($p->payments as $a)<div style="padding:8px 0;border-top:1px solid var(--line)"><div class="row between"><b>{{ money($a->amount_cents) }} to {{ $a->phone }}</b><span class="chip {{ ['succeeded'=>'chip-ok','pending'=>'chip-warn','timeout'=>'chip-bad','failed'=>'chip-bad'][$a->status] }}">{{ $a->status }}</span></div>
<div class="muted">{{ $a->created_at->format('d M H:i') }} {{ $a->transaction_id ? '· '.$a->transaction_id : '' }}</div>@if($a->result_desc)<div class="err">{{ $a->result_desc }}</div>@endif
@if(in_array($a->status,['timeout','pending']) && auth()->user()->hasPerm('wages.settle'))<p class="muted">Open the M-Pesa statement and check whether this left the account before choosing:</p>
<form method="post" action="/admin/payout-payments/{{ $a->id }}/confirm-paid" class="row">@csrf<input name="receipt" placeholder="M-Pesa receipt, e.g. SBK1X2Y3Z4" style="width:210px;min-height:36px"><button class="btn sm green">It was paid</button></form>
<form method="post" action="/admin/payout-payments/{{ $a->id }}/confirm-not-paid" style="margin-top:6px">@csrf<button class="btn sm danger" data-confirm="Only do this if the money did NOT leave the account.">It was not paid</button></form>@endif</div>@endforeach</div>@endif
</div></div>
@endsection
