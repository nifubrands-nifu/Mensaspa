@extends('layouts.admin')
@section('heading','Inventory')
@section('actions')<a class="btn" href="{{ route('admin.reports.show','usage') }}">Stock movements</a><a class="btn primary" href="{{ route('admin.resource.create','products') }}">Add product</a>@endsection
@section('content')
<div class="stats"><div class="stat"><div class="label">Stock value at cost</div><div class="v">{{ money($valuation) }}</div></div><div class="stat"><div class="label">Need reordering</div><div class="v">{{ $lowCount }}</div></div></div>
<form class="toolbar" method="get"><input type="search" name="q" value="{{ $term }}" placeholder="Name, SKU or barcode"><button class="btn sm">Search</button>
@foreach([''=>'All','low'=>'Reorder','retail'=>'Retail','consumable'=>'Consumables'] as $k=>$l)<a class="btn sm {{ ($view ?? '')===$k?'navy':'' }}" href="?view={{ $k }}">{{ $l }}</a>@endforeach</form>
<div class="tablewrap"><table class="t"><thead><tr><th>Product</th><th>Kind</th><th class="r">In stock</th><th class="r">Reorder at</th><th class="r">Cost</th><th>Supplier</th><th></th></tr></thead><tbody>
@forelse($products as $p)<tr><td><b>{{ $p->name }}</b><div class="muted">{{ $p->sku }} {{ $p->location }}</div></td><td>{{ $p->kind }}</td><td class="r">{{ $p->track_stock ? rtrim(rtrim(number_format($p->stock_qty,3),'0'),'.').' '.$p->unit : '-' }} @if($p->isLow())<span class="chip chip-warn">Reorder</span>@endif</td><td class="r">{{ $p->reorder_level + 0 }}</td><td class="r">{{ money($p->cost_cents) }}</td><td>{{ $p->supplier?->name }}</td><td class="r"><a class="btn sm" href="{{ route('admin.inventory.show',$p) }}">Stock</a></td></tr>@empty<tr><td colspan="7" class="empty">No products.</td></tr>@endforelse</tbody></table></div>
{{ $products->links() }}
@endsection
