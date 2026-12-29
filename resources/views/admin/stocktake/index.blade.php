@extends('layouts.admin')
@section('heading','Stock counts')
@section('content')
<form method="post" action="{{ route('admin.stocktake.store') }}" class="card row" style="margin-bottom:18px;max-width:720px">@csrf<label class="f" style="margin:0"><span>Name</span><input name="name" value="Count {{ now()->format('d M Y') }}" required></label><label class="f" style="margin:0"><span>What to count</span><select name="scope"><option value="all">Everything</option><option value="retail">Retail</option><option value="consumable">Consumables</option></select></label><button class="btn primary" style="align-self:flex-end">Start a count</button></form>
<div class="tablewrap"><table class="t"><thead><tr><th>Count</th><th>Started</th><th>By</th><th>Products</th><th>Status</th></tr></thead><tbody>@forelse($takes as $t)<tr><td><a href="{{ route('admin.stocktake.show',$t) }}">{{ $t->name }}</a></td><td>{{ $t->created_at->format('d M H:i') }}</td><td>{{ $t->starter?->name }}</td><td>{{ $t->items_count }}</td><td><span class="chip {{ $t->status==='posted'?'chip-ok':($t->status==='cancelled'?'chip-off':'chip-warn') }}">{{ $t->status }}</span></td></tr>@empty<tr><td colspan="5" class="empty">No counts yet.</td></tr>@endforelse</tbody></table></div>
{{ $takes->links() }}
@endsection
