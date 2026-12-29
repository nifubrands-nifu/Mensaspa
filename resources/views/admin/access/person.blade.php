@extends('layouts.admin')
@section('heading', $s->name.': access')
@section('actions')<a class="btn" href="{{ route('admin.resource.edit',['staff',$s->id]) }}">Back to staff</a>@endsection
@section('content')
<p class="muted" style="max-width:780px">{{ $s->name }} is a <b>{{ $s->roleLabel() }}</b>. By default they can do what that role can do. Use <b>Allow</b> to give one extra permission, or <b>Deny</b> to take one away, without changing the role for everyone.</p>
<form method="post">@csrf
@foreach($groups as $g => $perms)<div class="pcard" style="padding:12px 16px"><b>{{ $g }}</b>
@foreach($perms as $code => $label)@php $v = $ov[$code] ?? 'default'; $has = $role?->allows($code); @endphp
<div class="row between" style="padding:6px 0;border-top:1px solid var(--line)"><span>{{ $label }} <span class="muted">(role: {{ $has ? 'yes' : 'no' }})</span></span>
<select name="p[{{ str_replace('.','__',$code) }}]" style="width:auto"><option value="default" {{ $v==='default'?'selected':'' }}>Same as role</option><option value="allow" {{ $v==='allow'?'selected':'' }}>Allow</option><option value="deny" {{ $v==='deny'?'selected':'' }}>Deny</option></select></div>@endforeach</div>@endforeach
<button class="btn primary lg">Save</button></form>
@endsection
