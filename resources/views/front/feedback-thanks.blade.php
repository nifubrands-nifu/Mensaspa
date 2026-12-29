@extends('layouts.base')
@section('title','Thank you')
@section('body')
<div class="pub"><div class="pub__wrap"><header><img src="{{ branding_asset_url(setting('feedback_brand_logo'), setting('spa_logo')) ?: '/brand/logo-horizontal-dark.png' }}" alt="{{ setting('business_name', 'Spa') }}"></header><div class="card success"><div class="tick">✓</div><h2 class="display">Thank you</h2><p>Your feedback has been shared with the team.</p>
@if($fb->overall >= 4 && $link)<p>Glad you enjoyed it! Would you share that with others?</p><a class="btn primary lg" href="{{ $link }}">Leave a public review</a>@elseif($fb->overall <= 3)<p>We are sorry we missed the mark. A manager will look at what you wrote.</p>@endif<p style="margin-top:16px"><a href="/book">Book your next visit</a></p></div></div></div>
@endsection
