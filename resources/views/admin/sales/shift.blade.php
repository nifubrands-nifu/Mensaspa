@extends('layouts.admin')
@section('heading','Shift: '.$s->staff?->name.' · '.$s->opened_at->format('d M Y'))
@section('actions')<button class="btn" onclick="window.print()">Print Z report</button>@endsection
@section('content')
<div class="cols"><div class="card"><h3>{{ $s->status === 'closed' ? 'Z report' : 'X report (shift still open)' }}</h3>
<dl class="kv"><dt>Opened</dt><dd>{{ $s->opened_at->format('d M H:i') }}</dd><dt>Closed</dt><dd>{{ $s->closed_at?->format('d M H:i') ?? 'Open' }} {{ $s->closer ? '('.$s->closer->name.')' : '' }}</dd><dt>Opening float</dt><dd>{{ money($sum['opening_float_cents']) }}</dd>
@foreach($sum['sales_by_provider'] as $p => $v)<dt>{{ ucfirst($p) }} ({{ $v['count'] }})</dt><dd>{{ money($v['cents']) }}</dd>@endforeach
<dt><b>Total sales</b></dt><dd>{{ money($sum['sales_total_cents']) }}</dd><dt>Paid in</dt><dd>{{ money($sum['deposits_cents']) }}</dd><dt>Paid out</dt><dd>−{{ money($sum['withdrawals_cents']) }}</dd><dt>Cash refunds</dt><dd>−{{ money($sum['cash_refunds_cents']) }}</dd><dt>Expected cash</dt><dd>{{ money($sum['expected_cash_cents']) }}</dd>
@if($s->status==='closed')<dt>Counted</dt><dd>{{ money($s->counted_cash_cents) }}</dd><dt>Variance</dt><dd style="color:{{ $s->variance_cents<0?'var(--bad)':'inherit' }}">{{ money($s->variance_cents) }}</dd>@endif</dl>
@if($s->note)<p><b>Note:</b> {{ $s->note }}</p>@endif</div>
<div class="card"><h3>Cash movements</h3>@forelse($s->movements as $m)<div class="row between" style="padding:5px 0"><span>{{ $m->created_at->format('H:i') }} {{ str_replace('_',' ',$m->type) }} · {{ $m->reason }} <span class="muted">{{ $m->staff?->name }}</span></span><b>{{ money($m->amount_cents) }}</b></div>@empty<div class="muted">None.</div>@endforelse</div></div>
@endsection
