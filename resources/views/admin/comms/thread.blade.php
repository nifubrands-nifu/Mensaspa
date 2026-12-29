@extends('layouts.admin')
@section('heading', ($c?->name ?: '+'.$contact))
@section('actions')<a class="btn" href="{{ route('admin.comms.inbox') }}">Inbox</a>@if($c)<a class="btn" href="{{ route('admin.resource.edit',['customers',$c->id]) }}">Client</a>@endif @endsection
@section('content')
<div class="cols"><div class="card"><div style="max-height:56vh;overflow:auto;display:flex;flex-direction:column;gap:8px" id="msgs">
@foreach($msgs as $m)<div style="align-self:{{ $m->direction==='out'?'flex-end':'flex-start' }};max-width:78%;background:{{ $m->direction==='out'?'#dbf2fc':'#f1f4f8' }};padding:9px 13px;border-radius:12px"><div style="white-space:pre-wrap">{{ $m->body }}</div><div class="muted" style="font-size:11px;margin-top:3px">{{ $m->channel==='whatsapp'?'WhatsApp':'SMS' }} · {{ $m->created_at->format('d M H:i') }}@if($m->direction==='out') · {{ $m->status }}@endif @if($m->error)<span class="err"> {{ $m->error }}</span>@endif</div></div>@endforeach</div>
@perm('comms.send')
<form method="post" action="{{ route('admin.comms.reply',$contact) }}" style="margin-top:14px">@csrf
<label class="f"><span>Reply</span><textarea name="body" required>{{ old('body') }}</textarea></label>
<div class="row"><select name="channel" style="width:auto">@if($waOn)<option value="whatsapp" {{ $window?'selected':'' }}>WhatsApp {{ $window ? '(window open)' : '(window closed)' }}</option>@endif @if($smsOn)<option value="sms">SMS</option>@endif</select><button class="btn primary">Send</button></div>
@if($waOn && !$window)<p class="muted">WhatsApp only allows free replies for 24 hours after the client's last message. After that use SMS, or an approved template.</p>@endif</form>@endperm</div>
<div class="card"><h3>Client</h3>@if($c)<dl class="kv"><dt>Name</dt><dd>{{ $c->name }}</dd><dt>Tier</dt><dd>{{ $c->tier?->name ?? '-' }}</dd><dt>Points</dt><dd>{{ $c->points_balance }}</dd><dt>Visits</dt><dd>{{ $c->visits }}</dd><dt>WhatsApp</dt><dd>{{ $c->whatsapp_opt_in ? 'agreed' : 'not agreed' }}</dd><dt>SMS</dt><dd>{{ $c->sms_opt_out ? 'stopped' : 'ok' }}</dd></dl>@else<p class="muted">Not a saved client.</p>@endif</div></div>
@endsection
@push('scripts')<script>const mm=document.getElementById('msgs');mm.scrollTop=mm.scrollHeight</script>@endpush
