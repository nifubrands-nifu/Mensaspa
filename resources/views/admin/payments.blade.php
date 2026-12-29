@extends('layouts.admin')
@section('heading','Payment methods')
@section('content')
<p class="muted" style="max-width:760px">Switch on the ways guests can pay. Mobile money and card payments need your own account with the provider. Keys are stored encrypted and never shown again; leave a secret empty to keep the one saved. The callback address below must be reachable from the internet (HTTPS) so providers can tell us when a guest has paid.</p>
@foreach($cards as $c)
<div class="pcard"><header><h3>{{ $c['label'] }}</h3><div class="row">@if($c['row']->last_test_at)<span class="chip {{ $c['row']->last_test_ok ? 'chip-ok' : 'chip-bad' }}">{{ $c['row']->last_test_message }}</span>@endif<span class="chip {{ $c['row']->enabled ? 'chip-ok' : 'chip-off' }}">{{ $c['row']->enabled ? 'On' : 'Off' }}</span></div></header>
  <form method="post" action="{{ route('admin.payments') }}/{{ $c['code'] }}">@csrf
    <label class="check"><input type="checkbox" name="enabled" value="1" {{ $c['row']->enabled ? 'checked' : '' }}> Accept {{ $c['label'] }} at the till{{ !empty($c['tender']['deposit_ok']) ? ' and for booking deposits' : '' }}</label>
    @if($c['schema'])<div class="grid2">@foreach($c['schema'] as $f)
      <label class="f"><span>{{ $f['label'] }}{{ !empty($f['required']) ? ' *' : '' }}</span>
      @if($f['type'] === 'select')<select name="{{ $f['key'] }}">@foreach($f['options'] as $o)<option {{ ($c['settings'][$f['key']] ?? ($f['default'] ?? '')) === $o ? 'selected' : '' }}>{{ $o }}</option>@endforeach</select>
      @elseif($f['type'] === 'textarea')<textarea name="{{ $f['key'] }}" rows="4" style="font-family:var(--font-mono);font-size:12px">{{ $c['settings'][$f['key']] ?? '' }}</textarea>
      @elseif($f['type'] === 'secret')<input type="password" name="{{ $f['key'] }}" autocomplete="off" placeholder="{{ !empty($c['settings'][$f['key']]) ? '•••••• saved' : '' }}">
      @else<input type="text" name="{{ $f['key'] }}" value="{{ $c['settings'][$f['key']] ?? ($f['default'] ?? '') }}">@endif
      @if(!empty($f['help']))<div class="help">{{ $f['help'] }}</div>@endif</label>@endforeach</div>
      <div class="help" style="margin-bottom:12px">Callback address: <code>{{ $c['webhook'] }}</code></div>@endif
    <div class="row"><button class="btn primary">Save</button>
      @if($c['schema'])<button class="btn" formaction="{{ route('admin.payments') }}/{{ $c['code'] }}/test">Test saved connection</button>@endif
      @if($c['code'] === 'mpesa')<button class="btn" formaction="{{ route('admin.payments') }}/mpesa/action/register_c2b">Register paybill/till URLs (C2B)</button>@endif
      @if($c['code'] === 'pesapal')<button class="btn" formaction="{{ route('admin.payments') }}/pesapal/action/register_ipn">Register IPN</button>@endif</div>
  </form></div>
@endforeach
@endsection
