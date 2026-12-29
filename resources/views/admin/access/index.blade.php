@extends('layouts.admin')
@section('heading','Access: roles and permissions')
@section('actions')<a class="btn primary" href="{{ route('admin.access.create') }}">New role</a>@endsection
@section('content')
<p class="muted" style="max-width:820px">A role is a set of permissions. Give each person one role, then add exceptions for the odd case. Limits make the till ask for a supervisor's PIN instead of just saying no: a receptionist may give 10% off, anything bigger needs a manager to type their PIN. Every override is written to the audit trail.</p>
<div class="tablewrap"><table class="t"><thead><tr><th>Role</th><th>People</th><th>Permissions</th><th>Discount limit</th><th>Refund limit</th><th>Clock in first</th><th></th></tr></thead><tbody>
@foreach($roles as $r)<tr><td><b>{{ $r->name }}</b>@if($r->is_system) <span class="chip">system</span>@endif</td><td>{{ $counts[$r->slug] ?? 0 }}</td>
<td>@if(in_array('*',(array)$r->perms))<span class="chip chip-ok">Everything</span>@else{{ count((array)$r->perms) }} of {{ count(config('spa.permissions')) }}@endif</td>
<td>{{ $r->max_discount_percent === null ? 'No limit' : ($r->max_discount_percent + 0).'%' }}</td><td>{{ $r->max_refund_cents === null ? 'No limit' : ($r->max_refund_cents == 0 ? 'Needs approval' : money($r->max_refund_cents)) }}</td><td>{{ $r->needs_clock_in ? 'Yes' : 'No' }}</td>
<td class="r">@if(!$r->is_system)<a class="btn sm" href="{{ route('admin.access.edit',$r) }}">Edit</a>@endif</td></tr>@endforeach</tbody></table></div>
<h3 style="margin:24px 0 10px">What each role can do</h3>
<div class="tablewrap"><table class="t"><thead><tr><th>Permission</th>@foreach($roles as $r)<th class="center">{{ $r->name }}</th>@endforeach</tr></thead><tbody>
@foreach($groups as $g => $perms)<tr><td colspan="{{ $roles->count()+1 }}" style="background:var(--cream-100)"><b>{{ $g }}</b></td></tr>
@foreach($perms as $code => $label)<tr><td>{{ $label }}<div class="muted mono" style="font-size:11px">{{ $code }}</div></td>@foreach($roles as $r)<td class="center">{!! $r->allows($code) ? '<b style="color:var(--ok)">✓</b>' : '<span class="muted">·</span>' !!}</td>@endforeach</tr>@endforeach @endforeach</tbody></table></div>
@if($overrides->count())<h3 style="margin:24px 0 10px">People with exceptions</h3>
@foreach($overrides as $sid => $rows)<div style="padding:6px 0"><a href="{{ route('admin.access.person',$sid) }}"><b>{{ $rows->first()->staff?->name }}</b></a>: @foreach($rows as $o)<span class="chip {{ $o->effect==='allow'?'chip-ok':'chip-bad' }}">{{ $o->effect }} {{ $o->perm }}</span> @endforeach</div>@endforeach @endif
@endsection
