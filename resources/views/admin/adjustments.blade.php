@extends('layouts.admin')
@section('heading','Bonuses, deductions and advances')
@section('content')
<div class="cols"><div class="tablewrap"><table class="t"><thead><tr><th>Date</th><th>Staff</th><th>Type</th><th>Reason</th><th class="r">Amount</th><th></th></tr></thead><tbody>
@forelse($rows as $a)<tr><td>{{ $a->date->format('d M Y') }}</td><td>{{ $a->staff?->name }}</td><td>{{ $a->type }}</td><td>{{ $a->reason }}</td><td class="r">{{ money($a->amount_cents) }}</td><td class="r">@if($a->payout_id)<span class="chip chip-ok">in payout</span>@else<form method="post" action="/admin/adjustments/{{ $a->id }}" style="display:inline">@csrf @method('DELETE')<button class="btn sm danger">×</button></form>@endif</td></tr>@empty<tr><td colspan="6" class="empty">None.</td></tr>@endforelse</tbody></table>{{ $rows->links() }}</div>
<form method="post" class="card">@csrf<h3>Add</h3>
<label class="f"><span>Staff</span><select name="staff_id">@foreach($staff as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
<label class="f"><span>Type</span><select name="type"><option value="bonus">Bonus (added)</option><option value="deduction">Deduction (taken off)</option><option value="advance">Advance given (taken off next payout)</option></select></label>
<label class="f"><span>Amount</span><input type="number" name="amount" step="0.01" min="0.01" required></label><label class="f"><span>Date</span><input type="date" name="date" value="{{ today()->toDateString() }}"></label><label class="f"><span>Reason</span><input name="reason" required></label><button class="btn primary">Save</button></form></div>
@endsection
