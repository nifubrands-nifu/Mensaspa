@extends('layouts.base')
@section('title','Sign in')
@section('body')
<div class="login">
  @if(!empty($loginBackgroundUrl))
  <div class="login__hero login__hero--image">
    <img class="login__hero-image" src="{{ $loginBackgroundUrl }}" alt="{{ setting('business_name', 'Spa') }}" fetchpriority="high">
  </div>
  @else
  <div class="login__hero">
    <img class="logo" src="{{ branding_asset_url(setting('login_brand_logo'), setting('spa_logo')) ?: '/brand/logo-horizontal-dark.png' }}" alt="{{ setting('business_name', 'Spa') }}">
    <div><h1>Calm for your guests. Control for you.</h1><p>Appointments, till, commission, stock and loyalty in one place.</p></div>
    <div class="sched"><div class="sc"><b>Appointments</b>Book, move and check in from one calendar.</div><div class="sc"><b>Commission</b>Every therapist earns by their own rate, automatically.</div><div class="sc"><b>Loyalty</b>Points and tiers that clients can see and spend.</div></div>
  </div>
  @endif
  <div class="login__panel">
    <div class="tabs"><button id="tabPin" class="on" type="button">Staff PIN</button><button id="tabEmail" type="button">Email</button></div>
    <div id="pinBox">
      <div class="pindots" id="dots"></div>
      <div id="pinMsg" class="err center" style="min-height:22px"></div>
      <div class="pad" id="pad">
        @foreach([1,2,3,4,5,6,7,8,9] as $n)<button type="button" data-k="{{ $n }}">{{ $n }}</button>@endforeach
        <button type="button" data-k="back">⌫</button><button type="button" data-k="0">0</button><button type="button" class="go" data-k="go">Sign in</button>
      </div>
      <button id="clockSignIn" class="btn primary block" style="display:none;margin-top:14px" type="button">Clock in and sign in</button>
      <p class="center muted" style="margin-top:16px"><a href="/clock">Only clocking in or out?</a> · <a href="/book">Online booking</a></p>
    </div>
    <form id="emailBox" method="post" action="/login/email" style="display:none">
      @csrf
      @error('email')<div class="err">{{ $message }}</div>@enderror
      <label class="f"><span>Email</span><input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
      <label class="f"><span>Password</span><input type="password" name="password" autocomplete="current-password" required></label>
      <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
      <button class="btn primary lg block">Sign in</button>
    </form>
  </div>
</div>
@endsection
@push('scripts')
<script>
(function(){
  let pin='';const dots=document.getElementById('dots'),msg=document.getElementById('pinMsg'),clk=document.getElementById('clockSignIn');
  const draw=()=>{dots.innerHTML=Array.from({length:Math.max(4,pin.length)},(_,i)=>`<i class="${i<pin.length?'on':''}"></i>`).join('')};draw();
  async function go(clockIn){
    if(pin.length<4)return;msg.textContent='';
    const r=await fetch('/login/pin',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({pin,clock_in:!!clockIn})});
    const j=await r.json().catch(()=>({}));
    if(j.ok){location.href=j.redirect;return}
    msg.textContent=j.error||'Could not sign in.';clk.style.display=j.can_clock_in?'':'none';if(!j.can_clock_in){pin='';draw()}
  }
  document.getElementById('pad').addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;const k=b.dataset.k;
    if(k==='back')pin=pin.slice(0,-1);else if(k==='go')return go(false);else if(pin.length<8)pin+=k;draw();});
  clk.onclick=()=>go(true);
  document.addEventListener('keydown',e=>{if(document.getElementById('pinBox').style.display==='none')return;
    if(/^\d$/.test(e.key)&&pin.length<8){pin+=e.key;draw()}else if(e.key==='Backspace'){pin=pin.slice(0,-1);draw()}else if(e.key==='Enter')go(false)});
  const tp=document.getElementById('tabPin'),te=document.getElementById('tabEmail');
  tp.onclick=()=>{tp.classList.add('on');te.classList.remove('on');pinBox.style.display='';emailBox.style.display='none'};
  te.onclick=()=>{te.classList.add('on');tp.classList.remove('on');pinBox.style.display='none';emailBox.style.display=''};
  @if($errors->has('email')) te.click(); @endif
})();
</script>
@endpush
