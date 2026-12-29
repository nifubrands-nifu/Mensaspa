@extends('layouts.admin')
@section('heading','Message templates')
@section('content')
<p class="muted" style="max-width:820px">The wording of every automatic message. Use <code>{first_name}</code>, <code>{date}</code> and the other placeholders shown when you edit one. For WhatsApp, a message sent outside the 24 hour window must use a template that Meta approved: enter its exact name and list the placeholders in the order the template expects them.</p>
<div class="tablewrap"><table class="t"><thead><tr><th>Message</th><th>Goes to</th><th>Channels</th><th>WhatsApp template</th><th>Active</th><th></th></tr></thead><tbody>
@foreach($rows as $t)<tr><td><b>{{ $t->name }}</b><div class="muted mono" style="font-size:11px">{{ $t->event }}</div></td><td>{{ $t->audience }}</td><td>{{ collect($t->channels)->map(fn($c)=>$c==='whatsapp'?'WhatsApp':'SMS')->implode(' then ') ?: 'none' }}</td><td>{{ $t->wa_template ?: '-' }}</td><td>{!! $t->active ? '<span class="chip chip-ok">On</span>' : '<span class="chip chip-off">Off</span>' !!}</td><td class="r"><a class="btn sm" href="{{ route('admin.comms.templates.edit',$t) }}">Edit</a></td></tr>@endforeach</tbody></table></div>
@endsection
