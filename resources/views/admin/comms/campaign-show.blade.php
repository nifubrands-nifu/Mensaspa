@extends('layouts.admin')
@section('heading',$c->name)
@section('actions')<a class="btn" href="{{ route('admin.comms.campaigns') }}">Campaigns</a>@if(in_array($c->status,['draft','scheduled']))<form method="post" action="{{ route('admin.comms.campaigns.send',$c) }}" style="display:inline">@csrf<button class="btn green">Send now</button></form>@endif @if(in_array($c->status,['scheduled','sending']))<form method="post" action="{{ route('admin.comms.campaigns.cancel',$c) }}" style="display:inline">@csrf<button class="btn danger">Cancel</button></form>@endif @endsection
@section('content')
<div class="stats"><div class="stat"><div class="label">Status</div><div class="v" style="font-size:20px">{{ $c->status }}</div><div class="s">Audience now: {{ $audience }}</div></div><div class="stat"><div class="label">Recipients</div><div class="v">{{ $c->total }}</div></div><div class="stat"><div class="label">Sent</div><div class="v">{{ $c->sent }}</div></div><div class="stat"><div class="label">Delivered</div><div class="v">{{ $c->delivered }}</div></div><div class="stat"><div class="label">Failed</div><div class="v">{{ $c->failed }}</div></div></div>
<div class="card" style="margin-bottom:16px"><h3>Message</h3><p style="white-space:pre-wrap">{{ $c->body }}</p></div>
<div class="tablewrap"><table class="t"><tbody>@foreach($messages as $m)<tr><td>{{ $m->contact_name ?: $m->contact }}</td><td>{{ $m->channel }}</td><td><span class="chip">{{ $m->status }}</span></td><td class="err">{{ $m->error }}</td></tr>@endforeach</tbody></table></div>
@endsection
