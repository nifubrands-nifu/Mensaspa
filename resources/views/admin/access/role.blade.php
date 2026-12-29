@extends('layouts.admin')
@section('heading', $role->exists ? 'Edit role: '.$role->name : 'New role')
@section('content')
<form method="post" action="{{ $role->exists ? route('admin.access.update',$role) : route('admin.access.store') }}" class="card" style="max-width:900px">@csrf @if($role->exists) @method('PUT') @endif
<label class="f" style="max-width:360px"><span>Role name</span><input name="name" value="{{ old('name',$role->name) }}" required></label>
<div class="grid3"><label class="f"><span>Biggest discount without a supervisor (%)</span><input type="number" step="0.01" name="max_discount_percent" value="{{ old('max_discount_percent',$role->max_discount_percent) }}" placeholder="No limit"></label>
<label class="f"><span>Biggest refund without a supervisor</span><input type="number" step="0.01" name="max_refund" value="{{ old('max_refund', $role->max_refund_cents !== null ? $role->max_refund_cents/100 : '') }}" placeholder="No limit (0 = always ask)"></label>
<label class="f"><span>Biggest price change without a supervisor</span><input type="number" step="0.01" name="max_price_change" value="{{ old('max_price_change', $role->max_price_override_cents !== null ? $role->max_price_override_cents/100 : '') }}" placeholder="No limit"></label></div>
<label class="check"><input type="checkbox" name="needs_clock_in" value="1" {{ old('needs_clock_in',$role->needs_clock_in) ? 'checked' : '' }}> Must be clocked in before using the till</label>
<label class="check"><input type="checkbox" name="backoffice" value="1" {{ old('backoffice',$role->backoffice) ? 'checked' : '' }}> Works in the back office (shown the Back office button)</label>
<h3 style="margin:16px 0 8px">Permissions</h3>
@foreach($groups as $g => $perms)<div class="pcard" style="padding:12px 16px"><b>{{ $g }}</b><div class="grid2" style="margin-top:8px">@foreach($perms as $code => $label)<label class="check"><input type="checkbox" name="perms[]" value="{{ $code }}" {{ in_array($code, (array) old('perms', $role->perms ?? []), true) ? 'checked' : '' }}> {{ $label }}</label>@endforeach</div></div>@endforeach
<div class="row"><button class="btn primary lg">Save role</button><a class="btn" href="{{ route('admin.access') }}">Cancel</a></div></form>
@if($role->exists && !$role->is_system)<form method="post" action="{{ route('admin.access.destroy',$role) }}" style="margin-top:12px">@csrf @method('DELETE')<button class="btn danger" data-confirm="Remove this role?">Remove role</button></form>@endif
@endsection
