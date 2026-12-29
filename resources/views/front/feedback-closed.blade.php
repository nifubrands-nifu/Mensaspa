@extends('layouts.base')
@section('title','Feedback')
@section('body')<div class="pub"><div class="pub__wrap"><header><img src="{{ branding_asset_url(setting('feedback_brand_logo'), setting('spa_logo')) ?: '/brand/logo-horizontal-dark.png' }}" alt=""></header><div class="card"><h2 class="display">{{ $message }}</h2><p><a href="/book">Book a visit</a></p></div></div></div>@endsection
