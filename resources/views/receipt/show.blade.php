<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $o->number }} · {{ setting('business_name', 'MensaSpa') }}</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#eef1f4;color:#111;font:13px/1.38 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}.receipt{width:{{ (int)setting('receipt_paper_width','80') }}mm;max-width:100%;margin:22px auto;background:#fff;padding:7mm 5mm;box-shadow:0 1px 8px #0001}.brand{text-align:center;margin:0 0 18px}.brand img{display:block;max-width:42mm;max-height:20mm;object-fit:contain;margin:0 auto 5px}.brand h1{font:700 21px/1.2 Arial,sans-serif;margin:0}.center{text-align:center}.muted{color:#666}.rule{border:0;border-top:1px dashed #999;margin:11px 0}.row{display:flex;justify-content:space-between;gap:8px;align-items:flex-start}.row>span:last-child{text-align:right;white-space:nowrap}.item{margin:8px 0}.item-name{overflow-wrap:anywhere}.total{font-weight:800;font-size:16px}.qr-section{text-align:center;margin:10px 0}.qr-section svg{display:block;width:36mm;height:36mm;max-width:100%;margin:7px auto}.qr-section.feedback svg{width:36mm;height:36mm}.qr-url{font-size:8px;line-height:1.35;overflow-wrap:anywhere}.qr-label{font-weight:700}.qr-url{font-size:9px;overflow-wrap:anywhere}.footer{text-align:center;margin-top:12px}.actions{display:flex;justify-content:center;gap:8px;margin:15px auto}.actions button{border:1px solid #ddd;border-radius:8px;padding:10px 16px;background:#fff;font-weight:700}.actions .primary{background:#17243a;color:#fff}@media print{body{background:#fff}.receipt{margin:0;padding:3mm 3mm;width:{{ (int)setting('receipt_paper_width','80') }}mm;max-width:none;box-shadow:none}.actions{display:none}@page{size:{{ (int)setting('receipt_paper_width','80') }}mm auto;margin:0}}
</style></head><body>
@php
$logo = brand_image_url(setting('receipt_brand_logo') ?: setting('spa_logo') ?: setting('booking_brand_logo') ?: setting('feedback_brand_logo'));
$when = $o->closed_at ?? $o->opened_at;
@endphp
<main class="receipt" id="receipt">
  <header class="brand">
    @if(setting('receipt_show_logo', true) && $logo)<img src="{{ $logo }}" alt="{{ setting('business_name','MensaSpa') }} logo" onerror="this.style.display='none'">@endif
    <h1>{{ setting('business_name','MensaSpa') }}</h1>
    @if(setting('business_address'))<div>{{ setting('business_address') }}</div>@endif
    @if(setting('business_phone'))<div>{{ setting('business_phone') }}</div>@endif
    @if(setting('tax_pin'))<div>PIN {{ setting('tax_pin') }}</div>@endif
  </header>
  <hr class="rule">
  <div class="row"><span>{{ $o->status === 'paid' ? 'RECEIPT' : 'BILL (not paid)' }} {{ $o->number }}</span><span>{{ $when?->format('d M Y H:i') }}</span></div>
  <div class="row"><span>Client: {{ $o->customer?->name ?? 'Walk-in' }}</span><span>{{ $o->cashier?->name }}</span></div>
  <hr class="rule">
  @foreach($o->items as $i)
    <div class="item"><div class="row"><span class="item-name">{{ $i->qty }}× {{ $i->name }}{{ $i->variant_name ? ' ('.$i->variant_name.')' : '' }}</span><span>{{ money($i->unit_price_cents * $i->qty) }}</span></div>
    @if($i->staff)<div class="muted">by {{ $i->staff->name }}</div>@endif
    @if($i->discount_cents)<div class="row muted"><span>Discount</span><span>-{{ money($i->discount_cents) }}</span></div>@endif</div>
  @endforeach
  <hr class="rule">
  <div class="row"><span>Subtotal</span><span>{{ money($o->subtotal_cents) }}</span></div>
  @if($o->discount_cents)<div class="row"><span>Discounts</span><span>-{{ money($o->discount_cents) }}</span></div>@endif
  @if($o->service_charge_cents)<div class="row"><span>Service charge</span><span>{{ money($o->service_charge_cents) }}</span></div>@endif
  @if($o->tax_cents)<div class="row"><span>{{ setting('tax_inclusive') ? 'Includes ' : '' }}{{ setting('tax_label','VAT') }}</span><span>{{ money($o->tax_cents) }}</span></div>@endif
  @if($o->rounding_cents)<div class="row"><span>Rounding</span><span>{{ money($o->rounding_cents) }}</span></div>@endif
  @if($o->tip_cents)<div class="row"><span>Tip</span><span>{{ money($o->tip_cents) }}</span></div>@endif
  <div class="row total"><span>TOTAL</span><span>{{ money($o->payableCents()) }}</span></div>
  <hr class="rule">
  @foreach($o->payments->where('status','succeeded') as $pay)
    <div class="row"><span>{{ ucfirst($pay->provider) }}{{ $pay->receipt ? ' '.$pay->receipt : '' }}</span><span>{{ money($pay->amount_cents) }}</span></div>
    @if($pay->change_cents)<div class="row"><span>Change</span><span>{{ money($pay->change_cents) }}</span></div>@endif
  @endforeach
  @if($o->points_earned)<hr class="rule"><div class="center">Points earned: {{ $o->points_earned }}@if($o->customer) · Balance {{ $o->customer->points_balance }}@endif</div>@endif
  @if(setting('receipt_show_etims_qr', true) && $etims && $etims->status === 'sent')
    <hr class="rule"><section class="qr-section"><div class="qr-label">KRA eTIMS TAX RECEIPT</div>
      <div>Receipt no. {{ $etims->rcpt_no }}</div><div>Control unit {{ $etims->sdc_id }}</div>
      @if($qr){!! $qr !!}@else<div class="qr-url">{{ $etims->qr_url }}</div>@endif
    </section>
  @endif
  @if(setting('receipt_show_feedback_qr', true) && $o->status === 'paid' && setting('feedback_enabled',true))
    <hr class="rule"><section class="qr-section feedback"><div class="qr-label">Rate your visit</div>@if($fbQr){!! $fbQr !!}@endif<div class="qr-url">{{ $fbUrl }}</div></section>
  @endif
  @if($walletUrl && $walletQr)
    <hr class="rule"><section class="qr-section"><div class="qr-label">YOUR CUSTOMER WALLET</div>
      {!! $walletQr !!}
      <div>Scan to view your loyalty points, gift cards and bookings.</div>
      <div class="qr-url">{{ $walletUrl }}</div>
    </section>
  @endif
  <hr class="rule"><div class="footer">{{ setting('receipt_footer') ?: 'Thank you. See you soon.' }}</div>
</main>
<div class="actions"><button type="button" onclick="window.print()">Browser print</button><form id="directReceiptPrint" method="post" action="{{ route('receipt.print',$o) }}">@csrf<button class="primary" type="submit">Send to configured printer</button></form></div>
</body></html>
