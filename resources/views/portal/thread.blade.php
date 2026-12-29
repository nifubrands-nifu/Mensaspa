@extends('layouts.staff')
@section('heading',$c->name)
@section('content')
<div style="display:flex;flex-direction:column;gap:8px;margin-bottom:14px">@forelse($msgs as $m)<div style="align-self:{{ $m->direction==='out'?'flex-end':'flex-start' }};max-width:85%;background:{{ $m->direction==='out'?'#dbf2fc':'#fff' }};border:1px solid var(--line);padding:9px 12px;border-radius:12px"><div style="white-space:pre-wrap">{{ $m->body }}</div><div class="muted" style="font-size:11px">{{ $m->channel==='whatsapp'?'WhatsApp':'SMS' }} · {{ $m->created_at->format('d M H:i') }}@if($m->direction==='out') · {{ $m->status }}@endif</div></div>@empty<div class="empty">No messages yet.</div>@endforelse</div>
<form method="post" action="{{ route('staff.send',$contact) }}" class="card tight">@csrf<label class="f"><span>Message</span><textarea name="body" required rows="3">{{ old('body') }}</textarea></label>
<div class="row"><select name="channel" style="width:auto">@if($waOn)<option value="whatsapp" {{ $window?'selected':'' }}>WhatsApp {{ $window?'':'(window closed)' }}</option>@endif @if($smsOn && !$c->sms_opt_out)<option value="sms">SMS</option>@endif</select><button class="btn primary">Send</button></div>
@if($waOn && !$window)<p class="muted">WhatsApp free text works for 24 hours after the client last wrote. Otherwise use SMS.</p>@endif</form>
@endsection
