@extends('layouts.admin')
@section('heading','Feedback from '.($f->customer?->name ?? 'a guest'))
@section('actions')<a class="btn" href="{{ route('admin.feedback') }}">All feedback</a>@if($f->order)<a class="btn" href="{{ route('admin.sales.show',$f->order) }}">The sale</a>@endif @endsection
@section('content')
<div class="cols"><div class="card"><div style="font-size:30px;color:#F5B800">{{ str_repeat('★',$f->overall) }}<span style="color:#d5dce6">{{ str_repeat('★',5-$f->overall) }}</span></div><p style="white-space:pre-wrap;font-size:16px">{{ $f->comment ?: 'No comment.' }}</p>
<table class="t"><tbody>@foreach($f->items as $i)<tr><td>{{ $i->kind==='staff' ? 'Therapist' : 'Treatment' }}</td><td>{{ $i->kind==='staff' ? $i->staff?->name : $i->service?->name }}</td><td class="r"><b>{{ $i->rating }} ★</b></td></tr>@endforeach</tbody></table>
@if($f->allow_contact)<div class="flash ok" style="margin-top:12px">This client is happy to be contacted about it{{ $f->customer?->phone ? ': '.$f->customer->phone : '' }}.</div>@endif</div>
<form method="post" action="{{ route('admin.feedback.respond',$f) }}" class="card">@csrf<h3>What was done</h3>@if($f->handler)<p class="muted">Last handled by {{ $f->handler->name }}, {{ $f->handled_at?->format('d M H:i') }}</p>@endif
<label class="f"><span>Note (private)</span><textarea name="response_note">{{ $f->response_note }}</textarea></label>@perm('feedback.manage')<div class="row"><button class="btn" name="status" value="seen">Save</button><button class="btn green" name="status" value="resolved">Mark resolved</button></div>@endperm</form></div>
@endsection
