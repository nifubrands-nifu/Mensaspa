@extends('layouts.admin')
@section('heading','Receive goods without an order')
@section('content')
<form method="post" class="card" style="max-width:900px">@csrf
<div class="grid3"><label class="f"><span>Supplier</span><select name="supplier_id" required><option value="">Choose...</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></label><label class="f"><span>Supplier invoice no.</span><input name="invoice_no"></label><label class="f"><span>Received on</span><input type="date" name="received_on" value="{{ today()->toDateString() }}"></label></div>
<table class="t"><thead><tr><th>Product</th><th>Quantity</th><th>Unit cost</th></tr></thead><tbody id="rows"></tbody></table><button type="button" class="btn sm" id="more" style="margin:10px 0">+ Add a product</button>
<label class="check"><input type="checkbox" name="create_bill" value="1" checked> Record a supplier bill to pay later</label><button class="btn green lg">Receive into stock</button></form>
@endsection
@push('scripts')<script>const prods=@json($products->map(fn($p)=>['id'=>$p->id,'name'=>$p->name.' ('.$p->unit.')','cost'=>$p->cost_cents/100]));let n=0;
function add(){const i=n++;document.getElementById('rows').insertAdjacentHTML('beforeend',`<tr><td><select name="lines[${i}][product_id]" class="ps"><option value="">Choose...</option>${prods.map(p=>`<option value="${p.id}" data-c="${p.cost}">${esc(p.name)}</option>`).join('')}</select></td><td><input type="number" step="0.001" name="lines[${i}][qty]" style="width:110px"></td><td><input type="number" step="0.01" name="lines[${i}][unit_cost]" style="width:120px"></td></tr>`)}
document.getElementById('more').onclick=add;add();add();document.getElementById('rows').addEventListener('change',e=>{if(e.target.classList.contains('ps')){const c=e.target.closest('tr').querySelector('[name$="[unit_cost]"]');if(!c.value)c.value=e.target.selectedOptions[0].dataset.c||''}});</script>@endpush
