@extends('layouts.admin')
@section('heading',$s->name.': durations and prices')
@section('actions')<a class="btn" href="{{ route('admin.resource.index','services') }}">Services</a>@endsection
@section('content')
<form method="post" class="card" style="max-width:720px">@csrf
<p class="muted">Offer the same treatment in several lengths, e.g. 60 min, 90 min, 120 min. The client picks one at the till and online. Leave empty to use the single duration and price of the service.</p>
<div id="rows">@foreach($variants->where('active',true) as $i => $v)<div class="grid3"><input type="hidden" name="rows[{{ $i }}][id]" value="{{ $v->id }}"><label class="f"><span>Name</span><input name="rows[{{ $i }}][name]" value="{{ $v->name }}"></label><label class="f"><span>Minutes</span><input type="number" name="rows[{{ $i }}][duration_min]" value="{{ $v->duration_min }}"></label><label class="f"><span>Price</span><input type="number" step="0.01" name="rows[{{ $i }}][price]" value="{{ $v->price_cents/100 }}"></label></div>@endforeach</div>
<button class="btn sm" type="button" id="more">+ Add a duration</button> <button class="btn primary">Save</button></form>
@endsection
@push('scripts')
<script>let n={{ $variants->where('active',true)->count() }};document.getElementById('more').onclick=()=>{document.getElementById('rows').insertAdjacentHTML('beforeend',`<div class="grid3"><label class="f"><span>Name</span><input name="rows[${n}][name]" placeholder="90 min"></label><label class="f"><span>Minutes</span><input type="number" name="rows[${n}][duration_min]"></label><label class="f"><span>Price</span><input type="number" step="0.01" name="rows[${n}][price]"></label></div>`);n++};
@if($variants->where('active',true)->isEmpty())document.getElementById('more').click();@endif</script>
@endpush
