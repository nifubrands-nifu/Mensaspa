@extends('layouts.admin')
@section('heading','Owner Data Cleanup')
@section('content')
<div class="card" style="padding:18px;margin-bottom:18px;border:1px solid var(--bad)">
 <h3 style="margin-top:0;color:var(--bad)">Danger zone — Owner only</h3>
 <p>Permanent removal of selected sales, their linked payments/refunds and shift activity. Every action creates an audit log entry before deletion. This is intended for demo/test cleanup, not routine accounting corrections. Do not delete real business records unless authorized.</p>
</div>
<h3>Filter cleanup records</h3>
<form method="get" class="card" style="padding:14px;display:flex;gap:12px;align-items:end;flex-wrap:wrap;margin-bottom:18px">
<label>From date <input type="date" name="date_from" value="{{ request('date_from') }}"></label>
<label>To date <input type="date" name="date_to" value="{{ request('date_to') }}"></label>
<label>Specific shift <select name="shift_id"><option value="">All shifts</option>@foreach($allShifts as $x)<option value="{{ $x->id }}" @selected(request('shift_id')==$x->id)>Shift #{{ $x->id }} — {{ $x->opened_at?->format('d M Y') }} ({{ $x->status }})</option>@endforeach</select></label>
<button class="btn">Apply filters</button><a class="btn" href="{{ route('admin.data-cleanup') }}">Clear</a>
</form>
<h3>Sales / test tickets</h3>
<div class="tablewrap"><table class="t"><thead><tr><th>ID / Ticket</th><th>Date</th><th>Cashier</th><th>Status</th><th class="r">Total</th><th>Owner action</th></tr></thead><tbody>
@forelse($orders as $o)<tr><td>#{{ $o->id }} / {{ $o->number ?? '—' }}</td><td>{{ ($o->closed_at ?? $o->opened_at)?->format('d M Y H:i') }}</td><td>{{ $o->cashier?->name ?? '—' }}</td><td>{{ $o->status }}</td><td class="r">{{ money($o->payableCents()) }}</td><td><form method="post" action="{{ route('admin.data-cleanup.order',$o) }}" onsubmit="return confirm('Permanently delete this sale and linked transaction records? This cannot be undone.');">@csrf<input name="confirm_text" placeholder="Type DELETE" required style="width:110px"><button class="btn sm" style="background:var(--bad);color:white">Delete</button></form></td></tr>
@empty<tr><td colspan="6" class="empty">No sales found.</td></tr>@endforelse</tbody></table></div>{{ $orders->links() }}
<h3 style="margin-top:28px">Till shifts and shift activities</h3>
<div class="tablewrap"><table class="t"><thead><tr><th>Shift ID</th><th>Staff</th><th>Opened</th><th>Closed</th><th>Status</th><th>Activities</th><th>Owner action</th></tr></thead><tbody>
@forelse($shifts as $s)<tr><td>{{ $s->id }}</td><td>{{ $s->staff?->name ?? '—' }}</td><td>{{ $s->opened_at?->format('d M Y H:i') }}</td><td>{{ $s->closed_at?->format('d M Y H:i') ?? '—' }}</td><td>{{ $s->status }}</td><td>{{ $s->movements()->count() }}</td><td>@if($s->status!=='open')<form method="post" action="{{ route('admin.data-cleanup.shift',$s) }}" onsubmit="return confirm('Delete this closed shift and its cash movements? Associated sales and payments will be preserved but detached.');">@csrf<input name="confirm_text" placeholder="Type DELETE" required style="width:110px"><button class="btn sm" style="background:var(--bad);color:white">Delete</button></form>@else<span class="chip chip-warn">Open shift — protected</span>@endif</td></tr>
@empty<tr><td colspan="7" class="empty">No shifts found.</td></tr>@endforelse</tbody></table></div>{{ $shifts->links() }}
@endsection
