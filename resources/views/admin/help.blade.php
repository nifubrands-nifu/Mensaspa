@extends('layouts.admin')
@section('heading','Help')
@section('content')
<div class="card" style="max-width:820px"><h3>First day checklist</h3>
<ol><li><b>Settings</b>: business name, tax, service charge, opening hours.</li><li><b>Categories</b> and <b>Services</b>: the coloured tiles on the till. Set each service's price, minutes and commission.</li><li><b>Staff</b>: add each therapist with a PIN, pay type and commission rate. Set weekly hours under Schedule. Tick who does which service under Services › Therapists.</li><li><b>Payments</b>: switch on cash and card, connect M-Pesa, Airtel or Pesapal.</li><li><b>Products</b>: retail items and the consumables treatments use.</li><li><b>Loyalty</b>: points and tiers.</li><li>Share the booking link <code>{{ url('/book') }}</code> and put the clock screen <code>{{ url('/clock') }}</code> on a tablet at the staff door.</li></ol>
<h3 style="margin-top:20px">How money flows</h3>
<p>A sale is paid at the till. On payment the system works out each therapist's commission (their own rate for that service, else the service rate, else their default, else the business default), shares tips and service charge, takes stock off, awards loyalty points and finishes the booking. Refunds reverse commission and points. Payouts then gather unpaid commission, salary, tips and adjustments.</p>
<p class="muted">Cron: run <code>php artisan schedule:run</code> every minute. It checks waiting mobile-money payments, sends reminders and releases unpaid online bookings.</p></div>
@endsection
