@extends('layouts.admin')
@section('heading','New campaign')
@section('content')
<form method="post" action="{{ route('admin.comms.campaigns.save') }}" class="card" style="max-width:900px" id="cf">@csrf
<p class="muted">Only clients who agreed to receive offers (and have not said STOP) are included. Quiet hours and opt-outs are honoured.</p>
<div class="grid2"><label class="f"><span>Campaign name</span><input name="name" value="{{ old('name') }}" required></label><label class="f"><span>Send by</span><select name="channel"><option value="sms">SMS</option><option value="whatsapp" {{ !$waOn?'disabled':'' }}>WhatsApp (approved template)</option><option value="both" {{ !$waOn?'disabled':'' }}>WhatsApp, SMS if it fails</option></select></label></div>
<h3 style="margin:8px 0">Who</h3>
<div class="grid3"><label class="f"><span>Tier</span><select name="tiers[]" multiple size="3">@foreach($tiers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></label>
<label class="f"><span>Not visited for (days)</span><input type="number" name="inactive_days"></label><label class="f"><span>Visited in the last (days)</span><input type="number" name="active_days"></label>
<label class="f"><span>Birthday in month</span><select name="birthday_month"><option value="">Any</option>@for($i=1;$i<=12;$i++)<option value="{{ $i }}">{{ date('F',mktime(0,0,0,$i,1)) }}</option>@endfor</select></label>
<label class="f"><span>Spent at least</span><input type="number" name="min_spend" step="0.01"></label><label class="f"><span>At least this many visits</span><input type="number" name="min_visits"></label>
<label class="f"><span>Has had this service</span><select name="service_id"><option value="">Any</option>@foreach($services as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label>
<label class="check" style="margin-top:26px"><input type="checkbox" name="has_whatsapp" value="1"> Only clients on WhatsApp</label></div>
<div class="flash ok" id="aud">Counting...</div>
<h3 style="margin:8px 0">Message</h3>
<label class="f"><span>Text. Use {first_name}, {points}, {tier}, {business}, {link} <span class="muted" id="cnt"></span></span><textarea name="body" id="body" required>{{ old('body') }}</textarea></label>
<div class="grid3"><label class="f"><span>WhatsApp template name</span><input name="wa_template" value="{{ old('wa_template') }}"></label><label class="f"><span>Language</span><input name="wa_language" value="en"></label><label class="f"><span>Placeholders in order</span><input name="wa_params" placeholder="first_name"></label></div>
<label class="f" style="max-width:300px"><span>Send later (optional)</span><input type="datetime-local" name="scheduled_at"></label>
<div class="row"><button class="btn" name="action" value="draft">Save draft</button><button class="btn" name="action" value="schedule">Schedule</button><button class="btn green lg" name="action" value="send" data-confirm="Send this to everyone in the group now?">Send now</button></div></form>
@endsection
@push('scripts')<script>
const f=document.getElementById('cf'),aud=document.getElementById('aud');
async function count(){const fd=new FormData(f);const p=new URLSearchParams();for(const [k,v] of fd.entries()){if(!['body','name','wa_template','wa_language','wa_params','scheduled_at','channel','_token'].includes(k))p.append(k,v)}
 const r=await fetch('{{ route('admin.comms.campaigns.preview') }}?'+p,{headers:{'Accept':'application/json'}});const j=await r.json();aud.textContent=j.count+' client(s) will receive this.'}
f.addEventListener('change',count);f.addEventListener('input',e=>{if(e.target.type==='number')count()});count();
const b=document.getElementById('body'),c=document.getElementById('cnt');b.oninput=()=>{const n=b.value.length;c.textContent='('+n+' characters, about '+(n<=160?1:Math.ceil(n/153))+' SMS)'};
</script>@endpush
