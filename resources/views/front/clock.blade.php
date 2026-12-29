@extends('layouts.base')
@section('title','Clock in and out')
@section('body')
<div class="login">
  <div class="login__hero"><img class="logo" src="/brand/logo-horizontal-dark.png" alt="MensaSpa"><div><h1>Clock in. Clock out.</h1><p>Type your PIN once to start your day, and again to finish it.</p></div><div id="clockTime" class="display" style="color:#fff;font-size:54px">--:--</div></div>
  <div class="login__panel">
    <div class="pindots" id="dots"></div><div id="msg" class="center" style="min-height:48px;font-weight:600"></div>
    <div class="pad" id="pad">@foreach([1,2,3,4,5,6,7,8,9] as $n)<button type="button" data-k="{{ $n }}">{{ $n }}</button>@endforeach<button type="button" data-k="back">⌫</button><button type="button" data-k="0">0</button><button type="button" class="go" data-k="go">OK</button></div>
    <p class="center muted" style="margin-top:16px"><a href="/login">Till sign in</a></p>
  </div>
</div>
@endsection
@push('scripts')
<script>
let pin='';const dots=document.getElementById('dots'),msg=document.getElementById('msg');
const draw=()=>{dots.innerHTML=Array.from({length:Math.max(4,pin.length)},(_,i)=>`<i class="${i<pin.length?'on':''}"></i>`).join('')};draw();
setInterval(()=>{document.getElementById('clockTime').textContent=new Date().toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'})},1000);
async function go(){if(pin.length<4)return;
  const r=await fetch('/clock',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({pin})});
  const j=await r.json().catch(()=>({}));pin='';draw();
  if(j.ok){msg.style.color=j.state==='in'?'var(--ok)':'var(--navy-900)';msg.innerHTML=j.state==='in'?`Welcome, ${j.name}. Clocked in at ${j.time}.`:`Goodbye, ${j.name}. Clocked out at ${j.time} (${j.worked}).${j.warning?'<br><span style="color:var(--bad)">'+j.warning+'</span>':''}`;setTimeout(()=>msg.textContent='',6000)}
  else{msg.style.color='var(--bad)';msg.textContent=j.error||'Could not clock.'}}
document.getElementById('pad').addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;const k=b.dataset.k;if(k==='back')pin=pin.slice(0,-1);else if(k==='go')return go();else if(pin.length<8)pin+=k;draw()});
document.addEventListener('keydown',e=>{if(/^\d$/.test(e.key)&&pin.length<8){pin+=e.key;draw()}else if(e.key==='Backspace'){pin=pin.slice(0,-1);draw()}else if(e.key==='Enter')go()});
</script>
@endpush
