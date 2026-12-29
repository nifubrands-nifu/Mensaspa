@extends('layouts.admin')
@section('heading','Inbox')
@section('actions')<a class="btn" href="{{ route('admin.comms.log') }}">Message log</a>@endsection
@section('content')
<form class="toolbar" method="get"><input type="search" name="q" value="{{ $term }}" placeholder="Search a name, number or words"><button class="btn sm">Search</button></form>
<div class="tablewrap"><table class="t"><tbody>
@forelse($threads as $m)<tr style="cursor:pointer" onclick="location.href='{{ route('admin.comms.thread',$m->contact) }}'"><td style="width:60px"><span class="chip {{ $m->channel==='whatsapp'?'chip-ok':'chip-blue' }}">{{ $m->channel==='whatsapp'?'WA':'SMS' }}</span></td>
<td><b>{{ $m->contact_name ?: '+'.$m->contact }}</b>@if(($unread[$m->contact] ?? 0))<span class="chip chip-bad">{{ $unread[$m->contact] }} new</span>@endif<div class="muted">{{ $m->direction==='out'?'You: ':'' }}{{ \Illuminate\Support\Str::limit($m->body,110) }}</div></td><td class="r muted nowrap">{{ $m->created_at->diffForHumans() }}</td></tr>
@empty<tr><td class="empty">No conversations yet.</td></tr>@endforelse</tbody></table></div>
{{ $threads->links() }}
@endsection
