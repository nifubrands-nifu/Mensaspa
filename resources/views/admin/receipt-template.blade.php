@extends('layouts.admin')
@section('heading','Receipt Template Editor')
@section('content')
<div class="pcard" style="max-width:1000px"><header><h3>Design your customer receipt</h3><p class="muted">This editor controls the receipt shown from a completed sale. Upload or replace the MensaSpa logo under Tools → Portal branding. PNG, JPG and WebP logos are supported. Changes apply to new receipt previews immediately after saving.</p></header>
<form method="post" action="{{ route('admin.receipt-template.save') }}">@csrf
<div class="grid2">
<label class="f"><span>Paper width</span><select name="receipt_paper_width"><option value="58" @selected((string)setting('receipt_paper_width','80')==='58')>58 mm</option><option value="80" @selected((string)setting('receipt_paper_width','80')==='80')>80 mm</option></select></label>
<label class="f"><span>Thermal logo image mode</span><select name="receipt_logo_image_mode"><option value="raster" @selected(setting('receipt_logo_image_mode','raster')==='raster')>GS v 0 raster (modern ESC/POS)</option><option value="legacy" @selected(setting('receipt_logo_image_mode','raster')==='legacy')>ESC * legacy bit image (older printers)</option></select><small class="muted">If logo prints as a block or is missing, test the other mode. Depends on printer firmware.</small></label>
<label class="f"><span>Header alignment</span><select name="receipt_header_alignment"><option value="left" @selected(setting('receipt_header_alignment','center')==='left')>Left</option><option value="center" @selected(setting('receipt_header_alignment','center')==='center')>Centre</option><option value="right" @selected(setting('receipt_header_alignment','center')==='right')>Right</option></select></label>
<label class="check"><input type="checkbox" name="receipt_auto_print" value="1" @checked(setting('receipt_auto_print',true))> Automatically print completed receipts to the configured workstation printer</label>
<label class="check"><input type="checkbox" name="receipt_show_logo" value="1" @checked(setting('receipt_show_logo',true))> Show MensaSpa logo</label>
<label class="check"><input type="checkbox" name="receipt_show_tax_pin" value="1" @checked(setting('receipt_show_tax_pin',true))> Show tax PIN</label>
<label class="f" style="grid-column:1/-1"><span>Receipt content template</span><textarea id="receiptTemplate" name="receipt_template" rows="14" style="width:100%;font-family:var(--font-mono)">{{ setting('receipt_template') }}</textarea><small class="muted">Available tokens: {spa}, {address}, {phone}, {order}, {date}, {total}, {footer}. Leave blank to use the standard itemised receipt layout.</small></label>
<label class="f" style="grid-column:1/-1"><span>Footer message</span><textarea name="receipt_footer" rows="3" style="width:100%">{{ setting('receipt_footer') }}</textarea></label>
</div><button class="btn primary lg">Save receipt template</button>
</form></div>
<div class="pcard" style="max-width:1000px"><header><h3>Receipt preview</h3><p class="muted">Preview of the configured header and custom text. Actual item lines and totals are populated from each sale.</p></header>
<div id="receiptPreview" style="margin:auto;padding:18px;background:#fff;color:#111;border:1px dashed #888;font:12px/1.5 monospace;max-width:340px;text-align:{{ setting('receipt_header_alignment','center') }}">
@if(setting('receipt_show_logo',true) && (setting('receipt_brand_logo') || setting('spa_logo') || setting('booking_brand_logo')))<img src="{{ brand_image_url(setting('receipt_brand_logo') ?: setting('spa_logo') ?: setting('booking_brand_logo') ?: setting('feedback_brand_logo')) }}" alt="MensaSpa logo" style="display:block;max-width:120px;max-height:70px;object-fit:contain;margin:0 auto 8px">@endif
<strong>{{ setting('business_name','MensaSpa') }}</strong><br>{{ setting('business_address') }}<br>{{ setting('business_phone') }}<hr>
<pre id="receiptPreviewText" style="white-space:pre-wrap;font:inherit;margin:0">{{ setting('receipt_template') ?: "Receipt: {order}\nDate: {date}\nTotal: {total}\n{footer}" }}</pre>
</div></div>
<script>
(()=>{const input=document.getElementById('receiptTemplate'),preview=document.getElementById('receiptPreviewText');if(input&&preview)input.addEventListener('input',()=>{preview.textContent=input.value||'Standard itemised receipt layout will be used.';});})();
</script>
@endsection
