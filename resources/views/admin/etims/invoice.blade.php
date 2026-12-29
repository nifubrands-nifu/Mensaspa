@extends('layouts.admin')
@section('heading','eTIMS '.($i->type==='S'?'invoice ':'credit note ').$i->invc_no)
@section('actions')<a class="btn" href="{{ route('admin.etims') }}">All invoices</a>@endsection
@section('content')
<div class="cols"><div class="card"><h3>KRA response</h3><dl class="kv"><dt>Status</dt><dd>{{ $i->status }}</dd><dt>Receipt no.</dt><dd>{{ $i->rcpt_no }}</dd><dt>Control unit</dt><dd>{{ $i->sdc_id }} / {{ $i->mrc_no }}</dd><dt>Signature</dt><dd class="mono">{{ $i->rcpt_sign }}</dd><dt>Internal data</dt><dd class="mono">{{ $i->intrl_data }}</dd><dt>Attempts</dt><dd>{{ $i->attempts }}</dd></dl>@if($i->last_error)<p class="err">{{ $i->last_error }}</p>@endif<pre style="white-space:pre-wrap;font-size:12px">{{ json_encode($i->response, JSON_PRETTY_PRINT) }}</pre></div>
<div class="card"><h3>What was sent</h3><pre style="white-space:pre-wrap;font-size:12px;max-height:60vh;overflow:auto">{{ json_encode($i->request, JSON_PRETTY_PRINT) }}</pre></div></div>
@endsection
