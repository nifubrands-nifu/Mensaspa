@extends('layouts.admin')
@section('heading',$s->name.': products used')
@section('actions')<a class="btn" href="{{ route('admin.resource.index','services') }}">Services</a>@endsection
@section('content')
<form method="post" class="card" style="max-width:700px">@csrf
<p class="muted">What one treatment normally uses. The therapist can change the real amount at the till; stock goes down by the real amount when the treatment is paid, and the yield reports compare real against usual. Add consumable products first under Products.</p>
<div id="rows">
@foreach($s->consumables as $i => $c)<div class="grid2"><label class="f"><span>Product</span><select name="rows[{{ $i }}][product_id]">@foreach($products as $p)<option value="{{ $p->id }}" {{ $c->product_id==$p->id?'selected':'' }}>{{ $p->name }} ({{ $p->unit }})</option>@endforeach</select></label><label class="f"><span>Usual amount per treatment</span><input type="number" step="0.001" name="rows[{{ $i }}][qty]" value="{{ $c->qty + 0 }}"></label><label class="check" style="grid-column:1/-1"><input type="checkbox" name="rows[{{ $i }}][scale]" value="1" {{ $c->scale_by_duration ? 'checked' : '' }}> A longer session uses proportionally more (90 min = 1.5 x the {{ $s->duration_min }} min amount)</label></div>@endforeach
</div>
<button class="btn sm" type="button" id="more">+ Add a product</button> <button class="btn primary">Save</button></form>
@endsection
@push('scripts')
<script>let n={{ $s->consumables->count() }};const opts=`@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->unit }})</option>@endforeach`;
document.getElementById('more').onclick=()=>{document.getElementById('rows').insertAdjacentHTML('beforeend',`<div class="grid2"><label class="f"><span>Product</span><select name="rows[${n}][product_id]">${opts}</select></label><label class="f"><span>Usual amount per treatment</span><input type="number" step="0.001" name="rows[${n}][qty]"></label><label class="check" style="grid-column:1/-1"><input type="checkbox" name="rows[${n}][scale]" value="1"> A longer session uses proportionally more</label></div>`);n++}
@if($s->consumables->isEmpty())document.getElementById('more').click();@endif</script>
@endpush
