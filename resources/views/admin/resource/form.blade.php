@extends('layouts.admin')
@section('heading', ($m ? 'Edit ' : 'Add ') . strtolower($r->singular()))
@section('content')
<form method="post" enctype="multipart/form-data" action="{{ $m ? route('admin.resource.update', [$slug, $m->id]) : route('admin.resource.store', $slug) }}" class="card" style="max-width:860px">
  @csrf @if($m) @method('PUT') @endif
  @if($r->help())<p class="muted">{{ $r->help() }}</p>@endif
  <div class="grid2">
  @foreach($fields as $f)
    @php
      $name = $f['name']; $col = $f['column'] ?? $name; $type = $f['type'];
      $val = old($name);
      if ($type === 'multi_relation' && $val === null) {
    $val = $m ? $m->services()->pluck('services.id')->all() : [];
      }
      if ($val === null) {
        if ($m && empty($f['virtual'])) { $val = $m->{$col}; if ($type === 'money') $val = $val === null ? '' : number_format($val / 100, 2, '.', ''); }
        elseif ($m && !empty($f['virtual']) && $type === 'checkbox') { $val = $m->{$col} ?? false; }
        else { $val = $f['default'] ?? ($type === 'checkbox' ? false : ''); }
      }
      $wide = in_array($type, ['textarea', 'color']) || $name === 'description';
    @endphp
    <div style="{{ $wide ? 'grid-column:1/-1' : '' }}">
    @if($type === 'checkbox')
      <label class="check"><input type="checkbox" name="{{ $name }}" value="1" {{ $val ? 'checked' : '' }}> {{ $f['label'] }}</label>
    @else
      <label class="f"><span>{{ $f['label'] }}</span>
      @if($type === 'textarea')<textarea name="{{ $name }}">{{ $val }}</textarea>
      @elseif($type === 'select')<select name="{{ $name }}">@foreach($f['options'] as $k => $lab)<option value="{{ $k }}" {{ (string)$val === (string)$k ? 'selected' : '' }}>{{ $lab }}</option>@endforeach</select>
      @elseif($type === 'multi_relation')
        @php $opts = ($f['model'])::query()->orderBy('name')->get(); $selected = collect($val)->map(fn($x)=>(string)$x)->all(); @endphp
        <select name="{{ $name }}[]" multiple size="7" style="min-height:150px">@foreach($opts as $o)<option value="{{ $o->id }}" {{ in_array((string)$o->id, $selected, true) ? 'selected' : '' }}>{{ $o->name }}</option>@endforeach</select>
        <div class="help">Use Ctrl (Windows) or Command (Mac) to select multiple services.</div>
    @elseif($type === 'relation')
        @php $opts = ($f['model'])::query(); foreach (($f['where'] ?? []) as $wk => $wv) $opts->where($wk, $wv); $opts = $opts->orderBy('name')->get(); @endphp
        <select name="{{ $name }}">@if(!empty($f['nullable']))<option value="">None</option>@endif @foreach($opts as $o)<option value="{{ $o->id }}" {{ (string)$val === (string)$o->id ? 'selected' : '' }}>{{ $o->name }}</option>@endforeach</select>
      @elseif($type === 'money')<input type="number" step="0.01" min="0" name="{{ $name }}" value="{{ $val }}" inputmode="decimal">
      @elseif($type === 'color')<input type="text" name="{{ $name }}" value="{{ $val }}" maxlength="9" style="max-width:140px"><div class="palette">@foreach(($f['palette'] ?? []) as $c)<button type="button" data-color="{{ $c }}" style="background:{{ $c }}" aria-label="{{ $c }}"></button>@endforeach</div>
      @elseif($type === 'file')<input type="file" name="{{ $name }}" accept="image/*,.pdf">@if($m && $m->{$col})<div class="help"><a href="{{ asset('storage/'.$m->{$col}) }}" target="_blank">Current file</a></div>@endif
      @elseif($type === 'number')<input type="number" name="{{ $name }}" value="{{ $val }}" step="{{ $f['step'] ?? 1 }}">
      @else<input type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : $val }}" autocomplete="{{ $f['autocomplete'] ?? 'off' }}">
      @endif
      @if(!empty($f['help']))<div class="help">{{ $f['help'] }}</div>@endif
      @error($name)<div class="err">{{ $message }}</div>@enderror
      </label>
    @endif
    </div>
  @endforeach
  </div>
  <div class="row" style="margin-top:8px"><button class="btn primary lg">Save</button><a class="btn" href="{{ route('admin.resource.index', $slug) }}">Cancel</a>
    @if($m)<span style="flex:1"></span>
    <button class="btn danger" form="delForm" data-confirm="Remove this {{ strtolower($r->singular()) }}?">Remove</button>@endif</div>
</form>
@if($m)<form id="delForm" method="post" action="{{ route('admin.resource.destroy', [$slug, $m->id]) }}">@csrf @method('DELETE')</form>@endif
@endsection
