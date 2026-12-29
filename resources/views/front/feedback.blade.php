@extends('layouts.base')
@section('title','Rate your visit')
@section('body')
<div class="pub" style="--brand:{{ setting('feedback_brand_color', setting('booking_brand_color', '#80634d')) }}"><div class="pub__wrap"><header><img src="{{ branding_asset_url(setting('feedback_brand_logo'), setting('spa_logo')) ?: '/brand/logo-horizontal-dark.png' }}" alt="{{ setting('business_name', 'Spa') }}"></header>
<form method="post" class="card" id="fb">@csrf
<h2 class="display">How was your visit{{ $o->customer ? ', '.explode(' ',$o->customer->name)[0] : '' }}?</h2><p class="muted">Tap the stars. It takes a minute and helps us look after you and our team.</p>
@if($errors->any())<div class="flash bad">{{ $errors->first() }}</div>@endif
<div class="card tight"><b>Your visit overall</b><div class="stars" data-name="overall"></div><input type="hidden" name="overall" value="{{ old('overall') }}"></div>
@foreach($services as $s)<div class="card tight"><b>{{ $s->name }}</b><div class="stars" data-name="services[{{ $s->id }}]"></div><input type="hidden" name="services[{{ $s->id }}]"></div>@endforeach
@foreach($staff as $m)<div class="card tight"><b>Your therapist, {{ $m->name }}</b><div class="stars" data-name="staff[{{ $m->id }}]"></div><input type="hidden" name="staff[{{ $m->id }}]"><input name="staff_notes[{{ $m->id }}]" placeholder="A word for {{ explode(' ',$m->name)[0] }} (optional)" maxlength="300" style="margin-top:6px"></div>@endforeach
<label class="f"><span>Anything else you would like to tell us?</span><textarea name="comment" maxlength="1500">{{ old('comment') }}</textarea></label>
<label class="check"><input type="checkbox" name="allow_contact" value="1"> You may contact me about my feedback</label>
<button class="btn primary lg block">Send my feedback</button></form></div></div>
@endsection
@push('scripts')<script>
document.querySelectorAll('.stars').forEach(w=>{const inp=w.nextElementSibling;for(let i=1;i<=5;i++){const b=document.createElement('button');b.type='button';b.textContent='★';b.onclick=()=>{inp.value=i;[...w.children].forEach((x,k)=>x.classList.toggle('on',k<i))};w.appendChild(b)}});
document.getElementById('fb').addEventListener('submit',e=>{if(!document.querySelector('[name=overall]').value){e.preventDefault();toast('Please give your visit a star rating.','bad')}});
</script>@endpush
