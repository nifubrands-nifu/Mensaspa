@extends('layouts.admin')
@section('heading','Clock in and out')
@section('actions')<a class="btn" href="/clock" target="_blank">Open the clock screen</a><button class="btn primary" id="addAtt">Add or correct a record</button>@endsection
@section('content')
<form class="toolbar" method="get"><input type="date" name="from" value="{{ $from->toDateString() }}" style="width:auto"><input type="date" name="to" value="{{ $to->toDateString() }}" style="width:auto">
<select name="staff" style="width:auto"><option value="">Everyone</option>@foreach($staff as $s)<option value="{{ $s->id }}" {{ $sel == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select><button class="btn sm navy">Show</button></form>
<div class="tablewrap"><table class="t"><thead><tr><th>Staff</th><th>In</th><th>Out</th><th>Hours</th><th>How</th><th>Note</th><th></th></tr></thead><tbody>
@forelse($rows as $a)<tr><td>{{ $a->staff?->name }}</td><td>{{ $a->clock_in_at->format('D d M H:i') }}</td><td>{!! $a->clock_out_at ? $a->clock_out_at->format('H:i') : '<span class="chip chip-ok">On shift</span>' !!}</td><td>{{ round($a->minutes()/60,2) }}</td><td>{{ $a->method }}</td><td class="muted">{{ $a->note }}</td>
<td class="r"><button class="btn sm" data-edit="{{ json_encode(['id'=>$a->id,'staff_id'=>$a->staff_id,'in'=>$a->clock_in_at->format('Y-m-d\TH:i'),'out'=>$a->clock_out_at?->format('Y-m-d\TH:i')]) }}">Correct</button></td></tr>@empty<tr><td colspan="7" class="empty">No records.</td></tr>@endforelse</tbody></table></div>
{{ $rows->links() }}
@endsection
@push('scripts')
<script>
const staff=@json($staff->map(fn($s)=>['id'=>$s->id,'name'=>$s->name]));
function form(d){d=d||{};const m=modal({title:d.id?'Correct record':'Add a record',body:`<form method="post" id="af">@csrf${d.id?`<input type="hidden" name="id" value="${d.id}">`:''}
<label class="f"><span>Staff</span><select name="staff_id">${staff.map(s=>`<option value="${s.id}" ${s.id==d.staff_id?'selected':''}>${esc(s.name)}</option>`).join('')}</select></label>
<div class="grid2"><label class="f"><span>In</span><input type="datetime-local" name="clock_in_at" value="${d.in||''}" required></label><label class="f"><span>Out</span><input type="datetime-local" name="clock_out_at" value="${d.out||''}"></label></div>
<label class="f"><span>Why is it being changed? (kept on record)</span><input name="note" required></label></form>`,footer:'<button class="btn primary" id="afs">Save</button>'});
$('#afs',m.el).onclick=()=>{const f=$('#af',m.el);f.reportValidity()&&f.submit()}}
document.getElementById('addAtt').onclick=()=>form();
document.querySelectorAll('[data-edit]').forEach(b=>b.onclick=()=>{const d=JSON.parse(b.dataset.edit);form(d)});
</script>
@endpush
