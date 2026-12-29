<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $o->number }}</title><link rel="stylesheet" href="/css/spa.css"></head>
<body style="background:#eef2f6">
<div class="rcpt mensaspa-receipt" style="width:{{ setting('receipt_paper_width', '80') }}mm;max-width:100%;font-family:Arial,Helvetica,sans-serif">
<style>.mensaspa-receipt{box-sizing:border-box;padding:5mm 4mm;background:#fff;color:#172033;border:1px solid #e2e8f0;box-shadow:0 8px 30px #10243b12;font-size:12px;line-height:1.45}.mensaspa-receipt h2{font-size:19px;letter-spacing:.2px;margin:7px 0 3px}.mensaspa-receipt hr{border:0;border-top:1px dashed #9aa6b2;margin:10px 0}.mensaspa-receipt .l{display:flex;justify-content:space-between;gap:8px;align-items:flex-start;margin:4px 0}.mensaspa-receipt .l span:last-child{text-align:right;white-space:nowrap}.mensaspa-receipt .c{text-align:center}.mensaspa-receipt .muted{color:#667085;font-size:11px}.mensaspa-receipt .receipt-head{text-align:{{ in_array(setting('receipt_header_alignment','center'), ['left','center','right']) ? setting('receipt_header_alignment','center') : 'center' }};}</style>
@php
$receiptTemplate = trim((string) setting('receipt_template', ''));
$receiptCustom = strtr($receiptTemplate, ['{spa}' => (string) setting('business_name'), '{address}' => (string) setting('business_address'), '{phone}' => (string) setting('business_phone'), '{order}' => (string) $o->number, '{date}' => ($o->closed_at ?? $o->opened_at)->format('d M Y H:i'), '{total}' => money($o->payableCents()), '{footer}' => (string) setting('receipt_footer')]);
@endphp
<div class="receipt-head">
@if(setting('receipt_show_logo', true) && setting('spa_logo'))<div class="c"><img src="{{ branding_asset_url(setting('spa_logo')) }}" style="max-width:150px;max-height:70px" alt="Spa logo"></div>@endif
</div>
@if($receiptTemplate !== '')<pre style="white-space:pre-wrap;overflow-wrap:anywhere;margin:0">{{ $receiptCustom }}</pre>@else
  <h2>{{ setting('business_name') }}</h2>
  <div class="c">{{ setting('business_address') }}<br>{{ setting('business_phone') }}@if(setting('receipt_show_tax_pin', true) && setting('tax_pin'))<br>PIN {{ setting('tax_pin') }}@endif</div><hr>
  <div class="l"><span>{{ $o->status === 'paid' ? 'RECEIPT' : 'BILL (not paid)' }} {{ $o->number }}</span></div>
  <div class="l"><span>{{ ($o->closed_at ?? $o->opened_at)->format('d M Y H:i') }}</span><span>{{ $o->cashier?->name }}</span></div>
  @if($o->customer)<div>Client: {{ $o->customer->name }}</div>@endif<hr>
  @foreach($o->items as $i)
    <div class="l"><span>{{ $i->qty }}× {{ $i->name }}{{ $i->variant_name ? ' ('.$i->variant_name.')' : '' }}</span><span>{{ money($i->unit_price_cents * $i->qty) }}</span></div>
    @if($i->staff)<div class="muted">  by {{ $i->staff->name }}</div>@endif
    @if($i->discount_cents)<div class="l"><span>  discount</span><span>-{{ money($i->discount_cents) }}</span></div>@endif
  @endforeach<hr>
  <div class="l"><span>Subtotal</span><span>{{ money($o->subtotal_cents) }}</span></div>
  @if($o->discount_cents)<div class="l"><span>Discounts</span><span>-{{ money($o->discount_cents) }}</span></div>@endif
  @if($o->service_charge_cents)<div class="l"><span>Service charge</span><span>{{ money($o->service_charge_cents) }}</span></div>@endif
  @if($o->tax_cents)<div class="l"><span>{{ setting('tax_inclusive') ? 'Includes ' : '' }}{{ setting('tax_label') }}</span><span>{{ money($o->tax_cents) }}</span></div>@endif
  @if($o->rounding_cents)<div class="l"><span>Rounding</span><span>{{ money($o->rounding_cents) }}</span></div>@endif
  @if($o->tip_cents)<div class="l"><span>Tip</span><span>{{ money($o->tip_cents) }}</span></div>@endif
  <div class="l" style="font-size:15px;font-weight:700"><span>TOTAL</span><span>{{ money($o->payableCents()) }}</span></div><hr>
  @foreach($o->payments->where('status','succeeded') as $pay)
    <div class="l"><span>{{ ucfirst($pay->provider) }}{{ $pay->receipt ? ' '.$pay->receipt : '' }}</span><span>{{ money($pay->amount_cents) }}</span></div>
    @if($pay->change_cents)<div class="l"><span>Change</span><span>{{ money($pay->change_cents) }}</span></div>@endif
  @endforeach
  @if($o->points_earned)<hr><div class="c">Points earned: {{ $o->points_earned }}@if($o->customer) · Balance {{ $o->customer->points_balance }}@endif</div>@endif
  @if($etims)<hr><div class="c">KRA eTIMS {{ $etims->status === 'sent' ? '' : '(sending...)' }}</div>
    @if($etims->status === 'sent')<div class="l"><span>Receipt no.</span><span>{{ $etims->rcpt_no }}</span></div><div class="l"><span>Control unit</span><span>{{ $etims->sdc_id }}</span></div><div class="l"><span>Internal data</span><span style="word-break:break-all;text-align:right">{{ $etims->intrl_data }}</span></div><div class="l"><span>Signature</span><span style="word-break:break-all;text-align:right">{{ $etims->rcpt_sign }}</span></div>@if($qr)<div style="display:flex;justify-content:center;margin-top:8px">{!! $qr !!}</div>@endif @endif @endif
  @if($o->status === 'paid' && setting('feedback_enabled', true))<hr><div class="c">Rate your visit<br>@if($fbQr)<div style="display:flex;justify-content:center;margin:6px 0">{!! $fbQr !!}</div>@endif<span style="font-size:10px;word-break:break-all">{{ $fbUrl }}</span></div>@endif
  <hr><div class="c">{{ setting('receipt_footer') }}</div>
@endif
  <div class="noprint c" style="margin-top:14px"><button class="btn" onclick="window.print()">Manual print</button><form method="post" action="{{ route('receipt.print',$o) }}" style="display:inline">@csrf<button class="btn primary">Send to default receipt printer</button></form></div>
</div>
@if(setting('receipt_auto_print', true) && $o->status === 'paid' && $defaultReceiptPrinter && in_array($defaultReceiptPrinter->driver, ['windows_spooler','mac_spooler']))
<script>
(()=>{const key='mensaspa-auto-receipt-{{ $o->id }}';if(sessionStorage.getItem(key))return;sessionStorage.setItem(key,'1');const printer=@json($defaultReceiptPrinter->configuration['printer_name'] ?? '');if(!printer)return;const text=@json(trim(implode("\n", array_filter([setting('business_name','MensaSpa'),setting('business_address',''),setting('business_phone',''),'RECEIPT '.$o->number,($o->closed_at ?? $o->opened_at)->format('d M Y H:i'),...$o->items->map(fn($i)=>$i->qty.' x '.$i->name.'  '.money($i->unit_price_cents*$i->qty))->all(),'TOTAL '.money($o->payableCents()),...$o->payments->where('status','succeeded')->map(fn($p)=>ucfirst($p->provider).' '.money($p->amount_cents))->all(),setting('receipt_footer','Thank you for visiting.')]))));fetch('http://127.0.0.1:17891/print',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({printer_name:printer,content:text})}).then(r=>r.json()).then(d=>{if(!d.ok)throw new Error(d.error||'Print failed');}).catch(e=>console.warn('MensaSpa automatic receipt printing unavailable:',e));})();
</script>
@endif
@if(request('print'))<script>window.onload=()=>window.print()</script>@endif
</body></html>
