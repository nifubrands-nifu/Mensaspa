@extends('layouts.admin')
@section('heading','Sales')
@section('content')
<form class="toolbar" method="get"><input type="search" name="q" value="{{ request('q') }}" placeholder="Number, client name or phone"><input type="date" name="from" value="{{ request('from') }}" style="width:auto"><input type="date" name="to" value="{{ request('to') }}" style="width:auto">
<select name="status" style="width:auto"><option value="">Any status</option>@foreach(['paid','open','held','void'] as $s)<option {{ request('status')===$s?'selected':'' }}>{{ $s }}</option>@endforeach</select><button class="btn sm navy">Filter</button></form>
<div class="tablewrap"><table class="t"><thead><tr><th>Number</th><th>When</th><th>Client</th><th>Cashier</th><th class="r">Total</th><th>Status</th></tr></thead><tbody>@forelse($orders as $o)<tr><td><a href="{{ route('admin.sales.show',$o) }}">{{ $o->number }}</a></td><td>{{ ($o->closed_at ?? $o->opened_at)->format('d M H:i') }}</td><td>{{ $o->customer?->name ?? $o->label ?? 'Walk-in' }}</td><td>{{ $o->cashier?->name }}</td><td class="r">{{ money($o->payableCents()) }}</td><td><span class="chip {{ ['paid'=>'chip-ok','open'=>'chip-warn','held'=>'chip-blue','void'=>'chip-off'][$o->status] }}">{{ $o->status }}</span></td></tr>@empty<tr><td colspan="6" class="empty">No sales.</td></tr>@endforelse</tbody></table></div>
{{ $orders->links() }}
@endsection
