@extends('layouts.admin')
@section('heading','Purchase orders')
@section('actions')<a class="btn" href="{{ route('admin.purchasing.reorder') }}">Reorder suggestions</a>@perm('purchasing.manage')<a class="btn primary" href="{{ route('admin.purchasing.create') }}">New order</a>@endperm@endsection
@section('content')
<div class="stats"><div class="stat"><div class="label">On order</div><div class="v">{{ money($open) }}</div></div><div class="stat"><div class="label">Owed to suppliers</div><div class="v">{{ money($owing) }}</div><div class="s"><a href="{{ route('admin.purchasing.bills') }}">See bills</a></div></div><div class="stat"><div class="label">Waiting for approval</div><div class="v">{{ $waiting }}</div></div></div>
<form class="toolbar" method="get"><select name="status" style="width:auto"><option value="">Any status</option>@foreach(['draft','pending_approval','approved','sent','partial','received','cancelled'] as $s)<option {{ request('status')===$s?'selected':'' }}>{{ $s }}</option>@endforeach</select>
<select name="supplier" style="width:auto"><option value="">Any supplier</option>@foreach($suppliers as $s)<option value="{{ $s->id }}" {{ request('supplier')==$s->id?'selected':'' }}>{{ $s->name }}</option>@endforeach</select><button class="btn sm navy">Filter</button></form>
<div class="tablewrap"><table class="t"><thead><tr><th>Number</th><th>Supplier</th><th>Date</th><th>Needed by</th><th class="r">Total</th><th>Status</th></tr></thead><tbody>
@forelse($orders as $o)<tr><td><a href="{{ route('admin.purchasing.show',$o) }}">{{ $o->number }}</a></td><td>{{ $o->supplier?->name }}</td><td>{{ $o->ordered_on->format('d M Y') }}</td><td>{{ $o->expected_on?->format('d M') }}</td><td class="r">{{ money($o->total_cents) }}</td><td><span class="chip {{ ['draft'=>'','pending_approval'=>'chip-warn','approved'=>'chip-blue','sent'=>'chip-blue','partial'=>'chip-warn','received'=>'chip-ok','cancelled'=>'chip-off'][$o->status] }}">{{ str_replace('_',' ',$o->status) }}</span></td></tr>@empty<tr><td colspan="6" class="empty">No purchase orders yet.</td></tr>@endforelse</tbody></table></div>
{{ $orders->links() }}
@endsection
