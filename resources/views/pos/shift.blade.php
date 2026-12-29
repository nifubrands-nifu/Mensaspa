@extends('layouts.pos')
@section('title','Till shift')
@section('content')
<div class="pos-body">
  <div class="row between" style="margin-bottom:16px"><h1 class="display">Till shift</h1><a class="btn" href="/pos">Menu</a></div>
  @if(!$shift)
    <div class="card" style="max-width:520px"><h3>Open your shift</h3><p class="muted">Count the cash in the drawer and enter it as the opening float. Every payment, refund and cash movement is recorded against this shift.</p>
      <label class="f"><span>Opening float</span><input type="number" id="float" min="0" step="0.01" value="0" inputmode="decimal"></label>
      <button class="btn primary lg" id="openBtn">Open shift</button></div>
  @else
    <div class="stats">
      <div class="stat"><div class="label">Opened</div><div class="v" style="font-size:20px">{{ $shift->opened_at->format('D H:i') }}</div></div>
      <div class="stat"><div class="label">Opening float</div><div class="v">{{ money($summary['opening_float_cents']) }}</div></div>
      <div class="stat"><div class="label">Sales taken</div><div class="v">{{ money($summary['sales_total_cents']) }}</div></div>
      <div class="stat"><div class="label">Cash that should be in the drawer</div><div class="v">{{ money($summary['expected_cash_cents']) }}</div></div>
    </div>
    <div class="cols">
      <div class="card"><h3>Sales by method</h3>
        <table class="t"><tbody>@forelse($summary['sales_by_provider'] as $p => $v)<tr><td>{{ ucfirst($p) }}</td><td>{{ $v['count'] }}</td><td class="r">{{ money($v['cents']) }}</td></tr>@empty<tr><td class="muted">No payments yet.</td></tr>@endforelse</tbody></table>
        <dl class="kv" style="margin-top:14px"><dt>Cash sales</dt><dd>{{ money($summary['cash_sales_cents']) }}</dd><dt>Paid in</dt><dd>{{ money($summary['deposits_cents']) }}</dd><dt>Paid out (withdrawals, expenses, payouts)</dt><dd>{{ money($summary['withdrawals_cents']) }}</dd><dt>Cash refunds</dt><dd>{{ money($summary['cash_refunds_cents']) }}</dd><dt>Drawer opened without a sale</dt><dd>{{ $summary['no_sales'] }}</dd></dl>
        @if($summary['pending_payments'])<div class="flash bad" style="margin-top:12px">{{ $summary['pending_payments'] }} payment(s) still waiting for the provider. Confirm or cancel them before closing.</div>@endif
        @if($summary['pending_tickets'])<div class="flash" style="margin-top:12px">{{ $summary['pending_tickets'] }} unpaid ticket(s), balance {{ money($summary['pending_ticket_balance_cents']) }}. At close, each outstanding balance is posted as a staff-account deduction: assigned therapist/staff first, otherwise the cashier.</div>@endif
      </div>
      <div>
        <div class="card" style="margin-bottom:16px"><h3>Cash in or out</h3>
          <label class="f"><span>Amount</span><input type="number" id="mvAmt" min="0" step="0.01" inputmode="decimal"></label>
          <label class="f"><span>Reason</span><input type="text" id="mvWhy" placeholder="Float top-up, bank drop, taxi fare..."></label>
          <div class="row"><button class="btn" data-mv="deposit">Paid in</button><button class="btn" data-mv="withdrawal">Paid out</button>@perm('pos.no_sale')<button class="btn" data-mv="no_sale">No sale</button>@endperm</div>
          @foreach($movements as $m)<div class="row between muted" style="margin-top:8px"><span>{{ $m->created_at->format('H:i') }} {{ str_replace('_',' ',$m->type) }} · {{ $m->reason }}</span><b>{{ money($m->amount_cents) }}</b></div>@endforeach
        </div>
        <div class="card"><h3>Close the shift</h3><p class="muted">Count the drawer. If it differs from the expected amount you must say why. Any cash shortage is charged to the cashier's staff account. Unpaid tickets are allocated to their assigned staff member, or to the cashier if none is assigned.</p>
          <label class="f"><span>Cash counted</span><input type="number" id="counted" min="0" step="0.01" inputmode="decimal"></label>
          <label class="f"><span>Note (needed if the count is off)</span><input type="text" id="closeNote"></label>
          <button class="btn danger block" id="closeBtn">Close shift</button></div>
      </div>
    </div>
  @endif
</div>
@endsection
@push('scripts')
<script>
const go=()=>location.reload();
document.getElementById('openBtn')?.addEventListener('click',async()=>{try{await api('POST','/api/shift/open',{float:document.getElementById('float').value});go()}catch(e){}});
document.querySelectorAll('[data-mv]').forEach(b=>b.onclick=async()=>{try{await api('POST','/api/shift/movement',{type:b.dataset.mv,amount:mvAmt.value,reason:mvWhy.value});toast('Recorded.','ok');setTimeout(go,500)}catch(e){}});
document.getElementById('closeBtn')?.addEventListener('click',async()=>{
  if(!counted.value){toast('Enter the cash you counted.','bad');return}
  try{const r=await api('POST','/api/shift/close',{counted:counted.value,note:closeNote.value});const v=r.shift.variance_cents;
    modal({title:'Shift closed',body:`<div class="success"><div class="tick">✓</div><p>Expected ${money(r.shift.expected_cents)}, counted ${money(r.shift.counted_cents)}.</p><p><b style="color:${v===0?'var(--ok)':'var(--bad)'}">${v===0?'The drawer balances.':(v>0?'Over by ':'Short by ')+money(Math.abs(v))}</b></p></div>`,footer:'<a class="btn primary" href="/pos">Done</a>',onClose:()=>location.href='/pos'})}catch(e){}});
</script>
@endpush
