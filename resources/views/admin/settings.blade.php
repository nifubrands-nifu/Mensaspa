@extends('layouts.admin')
@section('heading','Settings')
@section('content')
<div style="max-width:960px">
<div class="pcard" id="portal-branding"><header><h3>Tools · Spa portal branding</h3><p class="muted">Upload separate images for the staff login, public booking and customer feedback pages. A login panel image replaces all left-panel text and branding; removing it restores the original panel. Each portal has its own logo and colour settings; the default spa logo remains a fallback.</p></header>
<div class="grid2">
@foreach([['spa','Default spa logo','spa_logo'],['login','Staff login logo','login_brand_logo'],['login_background','Staff login spa image / background','login_brand_background'],['booking','Online booking portal logo','booking_brand_logo'],['feedback','Customer feedback portal logo','feedback_brand_logo']] as [$portal,$label,$settingKey])
<div class="pcard" style="margin:0"><b>{{ $label }}</b>@if(setting($settingKey))<div style="padding:12px 0"><img src="{{ branding_asset_url(setting($settingKey)) }}" alt="{{ $label }} preview" style="max-width:100%;max-height:130px;object-fit:contain;border-radius:8px"></div>@else<p class="muted">No custom image uploaded yet.</p>@endif
<form method="post" action="{{ route('admin.settings.branding') }}" enctype="multipart/form-data">@csrf<input type="hidden" name="portal" value="{{ $portal }}"><label class="f"><span>Upload image (PNG/JPG/WebP, max 5 MB)</span><input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required></label><button class="btn">{{ setting($settingKey) ? 'Replace' : 'Upload' }} {{ strtolower($label) }}</button></form>
@if(setting($settingKey))<form method="post" action="{{ route('admin.settings.branding.remove') }}" style="margin-top:8px">@csrf @method('DELETE')<input type="hidden" name="portal" value="{{ $portal }}"><button class="btn danger" onclick="return confirm('Remove this image and restore the default?')">Remove / restore default</button></form>@endif</div>
@endforeach
</div><p class="muted">Branding is applied on the next page load. Booking and feedback each support their own accent colour below in settings.</p></div>
</div>
<form method="post" style="max-width:860px">@csrf
@foreach($schema as $group => $fields)
  <div class="pcard"><header><h3>{{ $group }}</h3></header><div class="grid2">
  @foreach($fields as $key => $def)
    @php $v = setting($key); @endphp
    @if($def[1] === 'bool')<label class="check" style="grid-column:1/-1"><input type="checkbox" name="{{ $key }}" value="1" {{ $v ? 'checked' : '' }}> {{ $def[0] }}</label>
    @elseif($def[1] === 'select')<label class="f"><span>{{ $def[0] }}</span><select name="{{ $key }}">@foreach($def[2] as $o => $lab)<option value="{{ $o }}" {{ (string)$v === (string)$o ? 'selected' : '' }}>{{ $lab }}</option>@endforeach</select></label>
    @elseif($def[1] === 'money')<label class="f"><span>{{ $def[0] }}</span><input type="number" step="0.01" name="{{ $key }}" value="{{ $v / 100 }}"></label>
    @elseif($key === 'receipt_template')<label class="f" style="grid-column:1/-1"><span>{{ $def[0] }}</span><textarea name="{{ $key }}" rows="10" style="font-family:var(--font-mono);width:100%">{{ $v }}</textarea><small class="muted">Tokens: {spa}, {address}, {phone}, {order}, {date}, {total}, {footer}. Leave blank to use the structured receipt layout.</small></label>
    @elseif($def[1] === 'bands')<label class="f" style="grid-column:1/-1"><span>{{ $def[0] }}</span><textarea name="{{ $key }}" rows="6" style="font-family:var(--font-mono)">@foreach((array)$v as [$w,$pc]){{ $w === null ? '' : number_format($w/100,2,'.','').',' }}{{ $pc }}
@endforeach</textarea></label>
    @else<label class="f"><span>{{ $def[0] }}</span><input type="{{ $def[1] === 'number' ? 'number' : ($def[1] === 'time' ? 'time' : ($def[1] === 'color' ? 'color' : 'text')) }}" step="any" name="{{ $key }}" value="{{ $def[1] === 'color' ? ($v ?: '#80634d') : $v }}"></label>@endif
  @endforeach</div></div>
@endforeach
<button class="btn primary lg">Save settings</button>
</form>
<div class="pcard" style="max-width:860px"><header><h3>ESC/POS printer test</h3></header><p class="muted">Save your network printer IP and port first. This sends a short real test receipt directly to the configured ESC/POS printer (typically TCP port 9100). Browser-print mode uses the workstation print dialog instead.</p><form method="post" action="{{ route('admin.settings.printer-test') }}">@csrf<label class="f"><span>Printer IP / hostname</span><input name="printer_host" value="{{ setting('printer_host') }}" required></label><label class="f"><span>Port</span><input type="number" name="printer_port" value="{{ setting('printer_port', 9100) }}" min="1" max="65535" required></label><button class="btn">Send test receipt</button></form></div>
<p class="muted" style="margin-top:18px">Receipt editor: upload the spa logo above, configure width and visibility, edit the template, then save. Browser receipts render the logo; raw ESC/POS text printers may require a printer-specific raster/logo profile for image output.</p>
<p class="muted" style="margin-top:18px">Loyalty rules live under Loyalty › Programme. Payment providers live under System › Payments.</p>
@endsection
