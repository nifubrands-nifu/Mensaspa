@extends('layouts.admin')
@section('heading',$t->name)
@section('actions')<a class="btn" href="{{ route('admin.stocktake') }}">All counts</a>@if($t->status==='counting')<a class="btn" href="?reveal=1">Show expected amounts</a>@endif<button class="btn" onclick="window.print()">Print sheet</button>@endsection
@section('content')
<div class="stats"><div class="stat"><div class="label">Counted</div><div class="v">{{ $counted }} / {{ $t->items->count() }}</div></div><div class="stat"><div class="label">Value of differences</div><div class="v" style="color:{{ $value<0?'var(--bad)':'inherit' }}">{{ money($value) }}</div></div></div>
<form method="post" action="{{ route('admin.stocktake.save',$t) }}">@csrf
<div class="tablewrap"><table class="t"><thead><tr><th>Product</th><th>Shelf</th>@unless($blind)<th class="r">System says</th>@endunless<th>Counted</th>@unless($blind)<th class="r">Difference</th><th class="r">Value</th>@endunless</tr></thead><tbody>
@foreach($t->items as $i)@php $v = $i->variance(); @endphp<tr><td>{{ $i->product?->name }}<div class="muted">{{ $i->product?->unit }}</div></td><td>{{ $i->product?->location }}</td>@unless($blind)<td class="r">{{ $i->expected_qty + 0 }}</td>@endunless
<td>@if($t->status==='counting')<input type="number" step="0.001" min="0" name="c[{{ $i->id }}]" value="{{ $i->counted_qty }}" style="width:120px">@else{{ $i->counted_qty }}@endif</td>
@unless($blind)<td class="r" style="color:{{ ($v ?? 0)<0?'var(--bad)':'inherit' }}">{{ $v === null ? '' : ($v + 0) }}</td><td class="r">{{ $v === null ? '' : money(round($v*$i->unit_cost_cents)) }}</td>@endunless</tr>@endforeach</tbody></table></div>
@if($t->status==='counting')<div class="row" style="margin-top:14px"><button class="btn primary">Save counts</button></div></form>
<div class="row" style="margin-top:12px"><form method="post" action="{{ route('admin.stocktake.post',$t) }}">@csrf<button class="btn green" data-confirm="Apply every counted difference to stock? Products you did not count are left alone.">Post the differences</button></form><form method="post" action="{{ route('admin.stocktake.cancel',$t) }}">@csrf<button class="btn danger" data-confirm="Cancel this count?">Cancel count</button></form></div>
<p class="muted">The count is blind by default: expected amounts are hidden so the counter does not copy them. Save, then "Show expected amounts" to review before posting.</p>@else</form>@endif
@endsection
