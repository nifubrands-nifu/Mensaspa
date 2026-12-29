@extends('layouts.admin')
@section('heading','Connect SMS and WhatsApp')
@section('content')
@foreach($cards as $c)
<div class="pcard"><header><h3>{{ $c['label'] }}</h3><div class="row">@if($c['row']->last_test_at)<span class="chip {{ $c['row']->last_test_ok ? 'chip-ok' : 'chip-bad' }}">{{ $c['row']->last_test_message }}</span>@endif<span class="chip {{ $c['row']->enabled ? 'chip-ok' : 'chip-off' }}">{{ $c['row']->enabled ? 'On' : 'Off' }}</span></div></header>
<form method="post" action="{{ route('admin.integrations.save',$c['code']) }}">@csrf
<label class="check"><input type="checkbox" name="enabled" value="1" {{ $c['row']->enabled ? 'checked' : '' }}> Use {{ $c['label'] }}</label>
<div class="grid2">@foreach($c['schema'] as $f)<label class="f"><span>{{ $f['label'] }}{{ !empty($f['required']) ? ' *' : '' }}</span>
@if($f['type']==='select')<select name="{{ $f['key'] }}">@foreach($f['options'] as $o)<option {{ ($c['settings'][$f['key']] ?? ($f['default'] ?? '')) === $o ? 'selected' : '' }}>{{ $o }}</option>@endforeach</select>
@elseif($f['type']==='secret')<input type="password" name="{{ $f['key'] }}" autocomplete="off" placeholder="{{ !empty($c['settings'][$f['key']]) ? '•••••• saved' : '' }}">
@else<input name="{{ $f['key'] }}" value="{{ $c['settings'][$f['key']] ?? ($f['default'] ?? '') }}">@endif
@if(!empty($f['help']))<div class="help">{{ $f['help'] }}</div>@endif</label>@endforeach</div>
@if($c['code']==='africastalking')<div class="help" style="margin-bottom:12px">In your Africa's Talking dashboard (SMS > Callback URLs) set:<br>Delivery reports: <code>{{ $c['webhook'] }}/delivery</code><br>Incoming messages: <code>{{ $c['webhook'] }}/incoming</code><br>Opt-out: <code>{{ $c['webhook'] }}/optout</code></div>
@else<div class="help" style="margin-bottom:12px">In Meta for Developers > WhatsApp > Configuration set the callback URL to <code>{{ $c['webhook'] }}</code> and the verify token you typed above, then subscribe to <b>messages</b>. Templates for business-started messages are created and approved in WhatsApp Manager.</div>@endif
<div class="row"><button class="btn primary">Save</button><button class="btn" formaction="{{ route('admin.integrations.test',$c['code']) }}">Test saved connection</button></div></form></div>
@endforeach
@endsection
