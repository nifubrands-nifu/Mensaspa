@extends('layouts.base')
@section('title','Feedback already received')
@section('body')
<div class="pub" style="--brand:{{ setting('feedback_brand_color', setting('booking_brand_color', '#80634d')) }}"><div class="pub__wrap"><header><img src="{{ brand_image_url(setting('feedback_brand_logo') ?: setting('spa_logo'), '/brand/logo-horizontal-dark.png') }}" alt="{{ setting('business_name', 'Spa') }}"></header><div class="card success"><h2 class="display">Feedback already received</h2><p>Thank you. We have already recorded your feedback for this visit, so this link cannot submit another response.</p><p><a href="/book">Book your next visit</a></p></div></div></div>
@endsection
