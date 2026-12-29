@extends('layouts.admin')
@section('heading','M-Pesa paybill and till payments')
@section('content')
<p class="muted" style="max-width:820px">When a client pays your paybill or till directly, they type an account number. If it is a booking reference (BK...) the deposit is applied by itself; if it is a sale number (S-000123) the open sale is paid. Anything else lands here for you to match. Register your addresses under Payments > M-Pesa > "Register paybill/till URLs".</p>
<div class="stats"><div class="stat"><div class="label">Waiting to be matched</div><div class="v">{{ $unmatched }}</div><div class="s">{{ money($sum) }}</div></div></div>
<div class="toolbar"><a class="btn sm" href="?status=unmatched">Unmatched</a><a class="btn sm" href="?">All</a></div>
<div class="tablewrap"><table class="t"><thead><tr><th>When</th><th>Receipt</th><th>Paid by</th><th>Account typed</th><th class="r">Amount</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($rows as $t)<tr><td class="nowrap">{{ $t->created_at->format('d M H:i') }}</td><td class="mono">{{ $t->trans_id }}</td><td>{{ trim($t->first_name.' '.$t->last_name) ?: $t->msisdn }}</td><td>{{ $t->bill_ref }}</td><td class="r">{{ money($t->amount_cents) }}</td><td><span class="chip {{ ['matched'=>'chip-ok','unmatched'=>'chip-warn','ignored'=>'chip-off'][$t->status] }}">{{ $t->status }}</span>@if($t->appointment)<div class="muted">{{ $t->appointment->ref }}</div>@endif</td>
<td class="r">@if($t->status==='unmatched')<form method="post" action="{{ route('admin.mpesa.match',$t) }}" class="row" style="justify-content:flex-end">@csrf<input name="ref" placeholder="BK... or S-..." style="width:140px;min-height:34px"><button class="btn sm primary">Match</button></form><form method="post" action="{{ route('admin.mpesa.ignore',$t) }}">@csrf<button class="btn sm ghost">Set aside</button></form>@endif</td></tr>@empty<tr><td colspan="7" class="empty">Nothing yet.</td></tr>@endforelse</tbody></table></div>
{{ $rows->links() }}
@endsection
