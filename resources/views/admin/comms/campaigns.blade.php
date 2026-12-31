@extends('layouts.admin')
@section('heading','Campaigns')
@section('actions')
@perm('comms.campaigns')
  <div class="comms-header-actions">
    <a class="btn primary" href="{{ route('admin.comms.campaigns.new') }}">New campaign</a>
  </div>
@endperm
@endsection
@section('content')
<div class="tablewrap"><table class="t"><thead><tr><th>Campaign</th><th>Channel</th><th>Status</th><th class="r">Recipients</th><th class="r">Sent</th><th class="r">Delivered</th><th class="r">Failed</th><th></th></tr></thead><tbody>
@forelse($rows as $c)<tr><td>{{ $c->name }}<div class="muted">{{ $c->created_at->format('d M Y') }}</div></td><td>{{ $c->channel }}</td><td><span class="chip">{{ $c->status }}</span>@if($c->scheduled_at && $c->status==='scheduled')<div class="muted">{{ $c->scheduled_at->format('d M H:i') }}</div>@endif</td><td class="r">{{ $c->total }}</td><td class="r">{{ $c->sent }}</td><td class="r">{{ $c->delivered }}</td><td class="r">{{ $c->failed }}</td><td class="r"><a class="btn sm" href="{{ route('admin.comms.campaigns.show',$c) }}">Open</a></td></tr>@empty<tr><td colspan="8" class="empty">No campaigns yet.</td></tr>@endforelse</tbody></table></div>
{{ $rows->links() }}
@endsection
