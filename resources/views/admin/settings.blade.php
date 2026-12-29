@extends('layouts.admin')
@section('heading','Settings')
@section('content')
<form method="post" style="max-width:860px">@csrf
@foreach($schema as $group => $fields)
  <div class="pcard"><header><h3>{{ $group }}</h3></header><div class="grid2">
  @foreach($fields as $key => $def)
    @php $v = setting($key); @endphp
    @if($def[1] === 'bool')<label class="check" style="grid-column:1/-1"><input type="checkbox" name="{{ $key }}" value="1" {{ $v ? 'checked' : '' }}> {{ $def[0] }}</label>
    @elseif($def[1] === 'select')<label class="f"><span>{{ $def[0] }}</span><select name="{{ $key }}">@foreach($def[2] as $o => $lab)<option value="{{ $o }}" {{ (string)$v === (string)$o ? 'selected' : '' }}>{{ $lab }}</option>@endforeach</select></label>
    @elseif($def[1] === 'money')<label class="f"><span>{{ $def[0] }}</span><input type="number" step="0.01" name="{{ $key }}" value="{{ $v / 100 }}"></label>
    @elseif($def[1] === 'bands')<label class="f" style="grid-column:1/-1"><span>{{ $def[0] }}</span><textarea name="{{ $key }}" rows="6" style="font-family:var(--font-mono)">@foreach((array)$v as [$w,$pc]){{ $w === null ? '' : number_format($w/100,2,'.','').',' }}{{ $pc }}
@endforeach</textarea></label>
    @else<label class="f"><span>{{ $def[0] }}</span><input type="{{ $def[1] === 'number' ? 'number' : ($def[1] === 'time' ? 'time' : 'text') }}" step="any" name="{{ $key }}" value="{{ $v }}"></label>@endif
  @endforeach</div></div>
@endforeach
<button class="btn primary lg">Save settings</button>
</form>
<p class="muted" style="margin-top:18px">Loyalty rules live under Loyalty › Programme. Payment providers live under System › Payments.</p>
@endsection
