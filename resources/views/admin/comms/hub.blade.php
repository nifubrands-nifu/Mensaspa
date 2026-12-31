@extends('layouts.admin')
@section('heading','Communications hub')
@section('actions')
<div class="comms-header-actions">
  <a class="btn" href="{{ route('admin.comms.inbox') }}">Inbox @if($unread)<span class="chip chip-bad">{{ $unread }}</span>@endif</a>
  @perm('comms.campaigns')
    <a class="btn primary" href="{{ route('admin.comms.campaigns.new') }}">New campaign</a>
  @endperm
</div>
@endsection
@section('content')
<div class="stats">
  <div class="stat"><div class="label">SMS, last 7 days</div><div class="v">{{ $sms['sent'] }}</div><div class="s">{{ $sms['delivered'] }} delivered · {{ $sms['failed'] }} failed</div>@if(!$smsOn)<div class="s"><a href="{{ route('admin.comms.settings') }}">Connect Africa's Talking</a></div>@endif</div>
  <div class="stat"><div class="label">WhatsApp, last 7 days</div><div class="v">{{ $wa['sent'] }}</div><div class="s">{{ $wa['delivered'] }} delivered · {{ $wa['failed'] }} failed</div>@if(!$waOn)<div class="s"><a href="{{ route('admin.comms.settings') }}">Connect WhatsApp</a></div>@endif</div>
  <div class="stat"><div class="label">SMS balance</div><div class="v" style="font-size:20px">{{ $balance ?: '-' }}</div><div class="s">Spent this month {{ money($cost) }}</div></div>
  <div class="stat"><div class="label">Unread replies</div><div class="v">{{ $unread }}</div><div class="s"><a href="{{ route('admin.comms.inbox') }}">Open the inbox</a></div></div>
</div>
<div class="cols"><div>
  <div class="card" style="margin-bottom:16px"><h3>How messages are sent</h3><p>Every automatic message (booking confirmation, reminder, thank-you, birthday, staff and supplier notices) tries <b>WhatsApp first and falls back to SMS</b> when WhatsApp is off, the client has not agreed to it, or the send fails. You can change the order per message under <a href="{{ route('admin.comms.templates') }}">Templates</a>. Offers only go to clients who agreed to receive them, and "STOP" replies are honoured.</p></div>
  <div class="card"><h3>Recent campaigns</h3><table class="t"><tbody>@forelse($campaigns as $c)<tr><td><a href="{{ route('admin.comms.campaigns.show',$c) }}">{{ $c->name }}</a></td><td>{{ $c->channel }}</td><td>{{ $c->sent }}/{{ $c->total }}</td><td><span class="chip">{{ $c->status }}</span></td></tr>@empty<tr><td class="muted">No campaigns yet.</td></tr>@endforelse</tbody></table></div></div>
<div class="card"><h3>Needs attention</h3>@forelse($failures as $m)<div style="padding:6px 0;border-bottom:1px solid var(--line)"><b>{{ $m->contact_name ?: $m->contact }}</b> <span class="muted">{{ $m->channel }} · {{ $m->event }}</span><div class="err">{{ $m->error }}</div></div>@empty<div class="muted">No failed messages.</div>@endforelse<p style="margin-top:10px"><a href="{{ route('admin.comms.log') }}?status=failed">All failed messages</a></p></div></div>
@endsection
