@extends('layouts.admin')
@section('heading','Sale '.$o->number)
@section('actions')<a class="btn" href="{{ route('receipt',$o) }}" target="_blank">Receipt</a>@endsection
@section('content')
<div class="cols"><div>
<div class="card" style="margin-bottom:16px"><div class="row between"><h3>{{ $o->customer?->name ?? $o->label ?? 'Walk-in' }}</h3><span class="chip">{{ $o->status }}</span></div>
<table class="t"><tbody>@foreach($o->items as $i)<tr><td>{{ $i->qty }}× {{ $i->name }} {{ $i->variant_name }}<div class="muted">{{ $i->staff?->name }}</div></td><td class="r">{{ money($i->line_cents) }}</td></tr>@endforeach</tbody>
<tfoot><tr><td>Subtotal {{ money($o->subtotal_cents) }} · discounts −{{ money($o->discount_cents) }} · service charge {{ money($o->service_charge_cents) }} · tax {{ money($o->tax_cents) }} · tip {{ money($o->tip_cents) }}</td><td class="r">{{ money($o->payableCents()) }}</td></tr></tfoot></table></div>
<div class="card"><h3>Payments</h3><table class="t"><tbody>@foreach($o->payments as $p)<tr><td>{{ $p->created_at->format('d M H:i') }}</td><td>{{ ucfirst($p->provider) }} <span class="muted">{{ $p->receipt }}</span></td><td><span class="chip {{ $p->status==='succeeded'?'chip-ok':'chip-off' }}">{{ $p->status }}</span></td><td class="r">{{ money($p->amount_cents) }}@if($p->refunds->sum('amount_cents'))<div class="muted">refunded {{ money($p->refunds->sum('amount_cents')) }}</div>@endif</td>
<td class="r">@if($p->status==='succeeded' && auth()->user()->hasPerm('pos.refund') && $p->amount_cents > $p->refunds->sum('amount_cents'))<button class="btn sm danger" data-refund="{{ $p->id }}" data-max="{{ ($p->amount_cents - $p->refunds->sum('amount_cents'))/100 }}">Refund</button>@endif</td></tr>@endforeach</tbody></table>
@foreach($o->refunds as $r)<div class="muted">Refund {{ money($r->amount_cents) }} ({{ $r->method }}) {{ $r->created_at->format('d M H:i') }}: {{ $r->reason }}</div>@endforeach</div></div>
<div><div class="card"><h3>Commission on this sale</h3>@forelse($o->commissions as $c)<div class="row between"><span>{{ $c->staff?->name }} · {{ str_replace('_',' ',$c->kind) }}</span><b>{{ money($c->amount_cents) }}</b></div>@empty<div class="muted">None earned.</div>@endforelse
<dl class="kv" style="margin-top:14px"><dt>Cashier</dt><dd>{{ $o->cashier?->name }}</dd><dt>Opened</dt><dd>{{ $o->opened_at->format('d M H:i') }}</dd><dt>Points earned</dt><dd>{{ $o->points_earned }}</dd>@if($o->appointment)<dt>Booking</dt><dd>{{ $o->appointment->ref }}</dd>@endif @if($o->void_reason)<dt>Void reason</dt><dd>{{ $o->void_reason }}</dd>@endif</dl></div></div></div>
@endsection
@push('scripts')
<script>document.querySelectorAll('[data-refund]').forEach(b=>b.onclick=()=>{const m=modal({title:'Refund',body:`<label class="f"><span>Amount (up to ${b.dataset.max})</span><input type="number" id="ra" step="0.01" max="${b.dataset.max}" value="${b.dataset.max}"></label><label class="f"><span>Reason</span><input id="rw"></label><p class="muted">Cash is paid from your open till shift. Mobile money and card refunds are paid back by you outside the system and recorded here.</p>`,footer:'<button class="btn danger" id="rg">Refund</button>'});
$('#rg',m.el).onclick=async()=>{try{const r=await api('POST','/api/payments/'+b.dataset.refund+'/refund',{amount:$('#ra',m.el).value,reason:$('#rw',m.el).value});m.close();toast(r.note,'ok');setTimeout(()=>location.reload(),1200)}catch(e){}}});</script>
@endpush
