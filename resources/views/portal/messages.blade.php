@extends('layouts.staff')
@section('heading','Messages')
@section('content')
<p class="muted">Messages to your clients go through the spa's central number, so everyone can see the conversation.</p>
@forelse($threads as $m)@php $c = $contacts[$m->contact] ?? null; @endphp<a href="{{ route('staff.thread',$m->contact) }}" style="text-decoration:none;color:inherit"><div class="card tight"><div class="row between"><b>{{ $c?->name ?? '+'.$m->contact }}</b>@if($unread[$m->contact] ?? 0)<span class="chip chip-bad">{{ $unread[$m->contact] }} new</span>@endif</div><div class="muted">{{ $m->direction==='out'?'You: ':'' }}{{ \Illuminate\Support\Str::limit($m->body,80) }}</div></div></a>@empty<div class="empty">No conversations yet. Open a client and press Message.</div>@endforelse
@endsection
