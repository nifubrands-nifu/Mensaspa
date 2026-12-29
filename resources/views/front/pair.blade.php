@extends('layouts.base')
@section('title','Pair this device')
@section('body')
<div class="login"><div class="login__hero"><img class="logo" src="/brand/logo-horizontal-dark.png" alt="MensaSpa"><div><h1>This device is not paired yet.</h1><p>For safety only paired phones, tills and screens can open the system. A manager makes a six-digit code for each one.</p></div><div></div></div>
<div class="login__panel">
@if($device)<div class="flash ok">This device is paired as <b>{{ $device->name }}</b> ({{ $device->kindLabel() }}).</div><a class="btn primary lg block" href="/login">Continue</a>
<form method="post" action="/pair/forget" style="margin-top:14px">@csrf<button class="btn danger block" data-confirm="Take this device out of the system?">Remove this device</button></form>
@else
<h2 class="display" style="margin-bottom:12px">Enter the pairing code</h2><div id="msg" class="err" style="min-height:22px"></div>
<label class="f"><span>Six-digit code from your manager</span><input id="code" inputmode="numeric" maxlength="8" autocomplete="off" value="{{ $prefill }}" style="font-size:28px;letter-spacing:8px;text-align:center"></label>
<button class="btn primary lg block" id="go">Pair this device</button>
@if($first)<hr style="margin:22px 0"><h3 class="display" style="font-size:17px">First time setting up?</h3><p class="muted">No device is paired yet, so the owner can pair this one with the owner email and password.</p>
<label class="f"><span>Owner email</span><input id="em" type="email" autocomplete="username"></label><label class="f"><span>Password</span><input id="pw" type="password" autocomplete="current-password"></label><label class="f"><span>Name for this device</span><input id="nm" value="Owner computer"></label><button class="btn navy block" id="boot">Pair as the owner</button>@endif
@endif</div></div>
@endsection
@push('scripts')
<script>
const post=async(u,b)=>{const r=await fetch(u,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf()},body:JSON.stringify(b),credentials:'same-origin'});return [r.ok,await r.json().catch(()=>({}))]};
const done=j=>{document.getElementById('msg').style.color='var(--ok)';document.getElementById('msg').textContent='Paired as '+j.name+'.';setTimeout(()=>location.href=j.next||'/login',700)};
document.getElementById('go')?.addEventListener('click',async()=>{const [ok,j]=await post('/pair',{code:document.getElementById('code').value});ok?done(j):document.getElementById('msg').textContent=j.error||'Could not pair.'});
document.getElementById('boot')?.addEventListener('click',async()=>{const [ok,j]=await post('/pair/bootstrap',{email:em.value,password:pw.value,name:nm.value});ok?done(j):document.getElementById('msg').textContent=j.error||(j.fields?Object.values(j.fields)[0][0]:'Could not pair.')});
@if($prefill)document.getElementById('go')?.click();@endif
</script>
@endpush
