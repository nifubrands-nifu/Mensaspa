@extends('layouts.admin')
@section('heading','Audit trail')
@section('content')
<form class="toolbar" method="get"><input type="search" name="event" value="{{ request('event') }}" placeholder="Event, e.g. refund, discount, price"><select name="staff" style="width:auto"><option value="">Anyone</option>@foreach($staff as $s)<option value="{{ $s->id }}" {{ request('staff')==$s->id?'selected':'' }}>{{ $s->name }}</option>@endforeach</select><button class="btn sm navy">Filter</button></form>
<div class="tablewrap"><table class="t"><thead><tr><th>When</th><th>Who</th><th>Event</th><th>On</th><th>Details</th><th>IP</th></tr></thead><tbody>@foreach($rows as $r)<tr><td class="nowrap">{{ $r->created_at->format('d M H:i:s') }}</td><td>{{ $r->staff?->name }}</td><td>{{ $r->event }}</td><td>{{ $r->entity_type }} {{ $r->entity_id }}</td><td class="muted mono" style="font-size:12px">{{ $r->meta ? json_encode($r->meta) : '' }}</td><td class="muted">{{ $r->ip }}</td></tr>@endforeach</tbody></table></div>
{{ $rows->links() }}
@endsection
