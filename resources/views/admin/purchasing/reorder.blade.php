@extends('layouts.admin')
@section('heading','Reorder suggestions')
@section('content')
<p class="muted" style="max-width:780px">Products at or below their reorder level, less anything already on order. Tick what to buy and start an order for each supplier.</p>
@forelse($groups as $sid => $items)
<form method="get" action="{{ route('admin.purchasing.create') }}" class="pcard"><header><h3>{{ $sid ? $suppliers[$sid] : 'No supplier set' }}</h3><button class="btn primary">Create order</button></header>
@if($sid)<input type="hidden" name="supplier" value="{{ $sid }}">@endif
<table class="t"><thead><tr><th>Product</th><th class="r">In stock</th><th class="r">Reorder at</th><th class="r">Already ordered</th><th>Order qty</th></tr></thead><tbody>@foreach($items as $r)<tr><td>{{ $r['product']->name }}</td><td class="r">{{ $r['product']->stock_qty + 0 }} {{ $r['product']->unit }}</td><td class="r">{{ $r['product']->reorder_level + 0 }}</td><td class="r">{{ $r['incoming'] + 0 }}</td><td><input type="number" step="0.001" name="p[{{ $r['product']->id }}]" value="{{ $r['qty'] + 0 }}" style="width:110px"></td></tr>@endforeach</tbody></table></form>
@empty<div class="empty">Nothing needs reordering.</div>@endforelse
@endsection
