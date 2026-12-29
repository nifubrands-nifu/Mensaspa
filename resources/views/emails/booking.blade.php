<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;color:#0B1633">
  <h2 style="color:#072D59">{{ $kind === 'cancelled' ? 'Booking cancelled' : ($kind === 'reminder' ? 'See you soon' : 'Your booking is confirmed') }}</h2>
  <p>Hi {{ $a->customer_name }},</p>
  <p>{{ $kind === 'cancelled' ? 'Your booking was cancelled.' : ($kind === 'reminder' ? 'A reminder of your visit.' : 'We have you booked in.') }}</p>
  <p><b>{{ $a->starts_at->format('l j F Y, H:i') }}</b><br>Reference {{ $a->ref }}</p>
  <ul>@foreach($a->items as $i)<li>{{ $i->name }} · {{ $i->duration_min }} min</li>@endforeach</ul>
  @if($kind !== 'cancelled')<p><a href="{{ url('/book/'.$a->ref.'?t='.$a->token) }}">View or cancel your booking</a></p>@endif
  <p style="color:#7A879E">{{ setting('business_name') }} · {{ setting('business_phone') }}<br>{{ setting('business_address') }}</p>
</div>
