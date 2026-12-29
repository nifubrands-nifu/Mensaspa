@extends('layouts.admin')
@section('heading', $po->number)
@section('actions')<a class="btn" href="{{ route('admin.purchasing.print',$po) }}" target="_blank">Print</a><a class="btn" href="{{ route('admin.purchasing') }}">All orders</a>@endsection
@section('content')
<div class="cols"><div>
<div class="card" style="margin-bottom:16px"><div class="row between"><h3>{{ $po->supplier?->name }}</h3><span class="chip">{{ str_replace('_',' ',$po->status) }}</span></div>
<table class="t"><thead><tr><th>Product</th><th class="r">Ordered</th><th class="r">Received</th><th class="r">Unit cost</th><th class="r">Line</th></tr></thead><tbody>@foreach($po->items as $i)<tr><td>{{ $i->product?->name }}</td><td class="r">{{ $i->qty + 0 }} {{ $i->product?->unit }}</td><td class="r">{{ $i->received_qty + 0 }}</td><td class="r">{{ money($i->unit_cost_cents) }}</td><td class="r">{{ money(round($i->qty*$i->unit_cost_cents)) }}</td></tr>@endforeach</tbody>
<tfoot><tr><td colspan="4">Subtotal {{ money($po->subtotal_cents) }} · tax {{ money($po->tax_cents) }}</td><td class="r">{{ money($po->total_cents) }}</td></tr></tfoot></table>
@if($po->notes)<p class="muted">{{ $po->notes }}</p>@endif</div>
@if($po->isOpen())@perm('purchasing.receive')
<form method="post" action="{{ route('admin.purchasing.receive',$po) }}" class="card">@csrf<h3>Receive goods</h3><p class="muted">Enter what actually arrived and what the invoice charged. Stock and average cost update when you save.</p>
<table class="t"><thead><tr><th>Product</th><th>Outstanding</th><th>Received now</th><th>Actual unit cost</th></tr></thead><tbody>@foreach($po->items as $i)@if($i->outstanding() > 0)<tr><td>{{ $i->product?->name }}<input type="hidden" name="lines[{{ $i->id }}][po_item_id]" value="{{ $i->id }}"></td><td>{{ $i->outstanding() + 0 }}</td><td><input type="number" step="0.001" name="lines[{{ $i->id }}][qty]" value="{{ $i->outstanding() + 0 }}" style="width:110px"></td><td><input type="number" step="0.01" name="lines[{{ $i->id }}][unit_cost]" value="{{ $i->unit_cost_cents/100 }}" style="width:120px"></td></tr>@endif @endforeach</tbody></table>
<div class="grid3" style="margin-top:12px"><label class="f"><span>Delivery note</span><input name="delivery_note"></label><label class="f"><span>Supplier invoice number</span><input name="invoice_no"></label><label class="f"><span>Received on</span><input type="date" name="received_on" value="{{ today()->toDateString() }}"></label></div>
<label class="check"><input type="checkbox" name="create_bill" value="1" checked> Record a supplier bill to pay later</label><button class="btn green lg">Receive into stock</button></form>@endperm @endif
</div>
<div><div class="card" style="margin-bottom:16px"><h3>Actions</h3>
@if($po->status==='draft')<a class="btn block" href="{{ route('admin.purchasing.edit',$po) }}" style="margin-bottom:8px">Edit</a><form method="post" action="{{ route('admin.purchasing.act',[$po,'submit']) }}">@csrf<button class="btn primary block">Submit</button></form>@endif
@if($po->status==='pending_approval')@perm('purchasing.approve')<form method="post" action="{{ route('admin.purchasing.act',[$po,'approve']) }}">@csrf<button class="btn green block">Approve</button></form>@endperm<p class="muted">Waiting for someone who can approve orders over {{ money(setting('po_approval_threshold_cents')) }}.</p>@endif
@if(in_array($po->status,['approved','sent']))<form method="post" action="{{ route('admin.purchasing.act',[$po,'send']) }}">@csrf<button class="btn navy block">{{ $po->status==='sent' ? 'Send again' : 'Send to supplier' }}</button></form><p class="muted">Messages the supplier on WhatsApp or SMS.</p>@endif
@if(!in_array($po->status,['received','cancelled']) && !$po->receipts->count())<form method="post" action="{{ route('admin.purchasing.act',[$po,'cancel']) }}" style="margin-top:8px">@csrf<button class="btn danger block" data-confirm="Cancel this order?">Cancel order</button></form>@endif</div>
<div class="card"><h3>Receipts</h3>@forelse($po->receipts as $g)<div style="padding:6px 0;border-bottom:1px solid var(--line)"><b>{{ $g->number }}</b> · {{ $g->received_on->format('d M') }} · {{ money($g->total_cents) }}<div class="muted">{{ $g->items->map(fn($i)=>($i->qty+0).' '.$i->product?->name)->implode(', ') }}</div></div>@empty<div class="muted">Nothing received yet.</div>@endforelse</div></div></div>
@endsection
