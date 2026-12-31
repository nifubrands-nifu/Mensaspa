@extends('layouts.admin')
@section('heading', $t->name)
@section('actions')<a class="btn" href="{{ route('admin.comms.templates') }}">All templates</a>@endsection
@section('content')
<div class="cols"><form method="post" class="card">@csrf
<label class="check"><input type="checkbox" name="active" value="1" {{ $t->active ? 'checked' : '' }}> This message is sent</label>
<label class="f"><span>Channels, in the order tried</span><select name="channels">@foreach(['whatsapp+sms'=>'WhatsApp, then SMS if it fails','sms+whatsapp'=>'SMS, then WhatsApp','sms'=>'SMS only','whatsapp'=>'WhatsApp only'] as $k=>$l)<option value="{{ $k }}" {{ implode('+',(array)$t->channels)===$k?'selected':'' }}>{{ $l }}</option>@endforeach</select></label>
<label class="f"><span>SMS text <span class="muted" id="cnt"></span></span><textarea name="sms_body" id="sms" maxlength="1000">{{ old('sms_body',$t->sms_body) }}</textarea></label>
<label class="f"><span>WhatsApp text (used when the client wrote to you in the last 24 hours)</span><textarea name="whatsapp_body">{{ old('whatsapp_body',$t->whatsapp_body) }}</textarea></label>
<div class="grid2"><label class="f"><span>Approved WhatsApp template name</span><input name="wa_template" value="{{ old('wa_template',$t->wa_template) }}" list="wat"></label><label class="f"><span>Template language</span><input name="wa_language" value="{{ old('wa_language',$t->wa_language) }}"></label></div>
<datalist id="wat">@foreach($waTemplates as $w)<option value="{{ $w['name'] }}">{{ $w['language'] }}</option>@endforeach</datalist>
<label class="f"><span>Meta template variables in body order, separated by commas</span><input name="wa_params" value="{{ old('wa_params',implode(', ',(array)$t->wa_params)) }}" placeholder="first_name, date, time"><div class="help">For Meta body "Hi {{1}}, your appointment is on {{2}} at {{3}}", enter the matching app fields in this exact order. Use numbered variables in Meta and provide a realistic sample for each when submitting.</div></label>
<button class="btn primary lg">Save</button></form>
<div><div class="card" style="margin-bottom:14px"><h3>Placeholders</h3><p>@foreach($vars as $v)<code>{{ '{'.$v.'}' }}</code> @endforeach</p></div>
<form method="post" action="{{ route('admin.comms.templates.test',$t) }}" class="card">@csrf<h3>Send a test</h3><label class="f"><span>Phone number</span><input name="phone" placeholder="07xx xxx xxx"></label><button class="btn">Send test</button></form></div></div>
@endsection
@push('scripts')<script>const s=document.getElementById('sms'),c=document.getElementById('cnt');const u=()=>{const n=s.value.length;c.textContent='('+n+' characters, about '+(/^[\x20-\x7E\n\r]*$/.test(s.value)?(n<=160?1:Math.ceil(n/153)):(n<=70?1:Math.ceil(n/67)))+' SMS)'};s.oninput=u;u()</script>@endpush
