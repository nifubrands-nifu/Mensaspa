@extends('layouts.admin')
@section('heading',$s->name.': therapists')
@section('actions')<a class="btn" href="{{ route('admin.resource.index','services') }}">Services</a>@endsection
@section('content')
<form method="post">@csrf
<p class="muted" style="max-width:760px">Tick who can do this service. If nobody is ticked, every therapist can. You can give a person their own commission for it (it beats the service rate and their default) and their own price, for example a senior therapist.</p>
<div class="tablewrap"><table class="t"><thead><tr><th>Can do it</th><th>Therapist</th><th>Commission type</th><th>Value</th><th>Own price</th></tr></thead><tbody>
@foreach($staff as $m)@php $l = $links[$m->id] ?? null; $pv = $l?->pivot; @endphp
<tr><td><input type="checkbox" name="on[{{ $m->id }}]" value="1" {{ $l ? 'checked' : '' }}></td><td>{{ $m->name }}</td>
<td><select name="rows[{{ $m->id }}][commission_type]"><option value="">Default</option><option value="percent" {{ $pv?->commission_type==='percent'?'selected':'' }}>Percent</option><option value="fixed" {{ $pv?->commission_type==='fixed'?'selected':'' }}>Fixed amount</option></select></td>
<td><input type="number" step="0.01" name="rows[{{ $m->id }}][commission_value]" value="{{ $pv?->commission_value }}"></td>
<td><input type="number" step="0.01" name="rows[{{ $m->id }}][price]" value="{{ $pv?->price_cents !== null ? $pv->price_cents/100 : '' }}" placeholder="{{ $s->price_cents/100 }}"></td></tr>@endforeach</tbody></table></div>
<button class="btn primary lg" style="margin-top:14px">Save</button></form>
@endsection
