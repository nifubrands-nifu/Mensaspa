@extends('layouts.admin')
@section('heading','Message log')
@section('content')
<form class="toolbar" method="get"><input type="search" name="q" value="{{ request('q') }}" placeholder="Number, name or words">
<select name="channel" style="width:auto"><option value="">Any channel</option><option value="sms" {{ request('channel')==='sms'?'selected':'' }}>SMS</option><option value="whatsapp" {{ request('channel')==='whatsapp'?'selected':'' }}>WhatsApp</option></select>
<select name="status" style="width:auto"><option value="">Any status</option>@foreach(['queued','sent','delivered','read','failed','received'] as $s)<option {{ request('status')===$s?'selected':'' }}>{{ $s }}</option>@endforeach</select>
<select name="event" style="width:auto"><option value="">Any message</option>@foreach($events as $e)<option {{ request('event')===$e?'selected':'' }}>{{ $e }}</option>@endforeach</select><button class="btn sm navy">Filter</button></form>
<div class="tablewrap"><table class="t"><thead><tr><th>When</th><th>To / from</th><th>Channel</th><th>Message</th><th>Status</th><th class="r">Cost</th><th></th></tr></thead><tbody>
@foreach($rows as $m)<tr><td class="nowrap">{{ $m->created_at->format('d M H:i') }}</td><td>{{ $m->direction==='in'?'← ':'' }}{{ $m->contact_name ?: '+'.$m->contact }}<div class="muted">{{ $m->event }}</div></td><td>{{ $m->channel }}{{ $m->wa_template ? ' · tpl' : '' }}</td><td>{{ \Illuminate\Support\Str::limit($m->body,90) }}@if($m->error)<div class="err">{{ $m->error }}</div>@endif</td>
<td><span class="chip {{ ['delivered'=>'chip-ok','read'=>'chip-ok','sent'=>'chip-blue','failed'=>'chip-bad','queued'=>'chip-warn'][$m->status] ?? '' }}">{{ $m->status }}</span></td><td class="r">{{ $m->cost_cents ? money($m->cost_cents) : '' }}</td>
<td class="r">@if($m->status==='failed' && $m->direction==='out')<form method="post" action="{{ route('admin.comms.retry',$m->id) }}">@csrf<button class="btn sm">Retry</button></form>@endif</td></tr>@endforeach</tbody></table></div>
{{ $rows->links() }}
@endsection
