@extends('layouts.admin')
@section('heading','Payment log')
@section('content')
<div class="tablewrap"><table class="t"><thead><tr><th>When</th><th>Sale</th><th>Method</th><th class="r">Amount</th><th>Status</th><th>Reference</th><th>By</th><th>Message</th></tr></thead><tbody>
@foreach($payments as $p)<tr><td>{{ $p->created_at->format('d M H:i') }}</td><td>@if($p->order)<a href="{{ route('admin.sales.show',$p->order) }}">{{ $p->order->number }}</a>@else{{ $p->kind }}@endif</td><td>{{ ucfirst($p->provider) }}</td><td class="r">{{ money($p->amount_cents) }}</td><td><span class="chip {{ ['succeeded'=>'chip-ok','pending'=>'chip-warn','failed'=>'chip-bad','cancelled'=>'chip-off'][$p->status] }}">{{ $p->status }}</span>@if(($p->meta['late_success'] ?? false))<span class="chip chip-bad">late: check</span>@endif</td><td class="mono">{{ $p->receipt ?: $p->reference }}</td><td>{{ $p->staff?->name }}</td><td class="muted">{{ $p->message }}</td></tr>@endforeach</tbody></table></div>
{{ $payments->links() }}
@endsection
