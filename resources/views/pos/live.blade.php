@extends('layouts.pos')
@section('title','Rooms')
@section('content')
<div class="pos-body" style="max-width:1400px"><div class="row between"><h1 class="display">Room board</h1><div class="row"><a class="btn" href="/pos">Menu</a><a class="btn" href="/pos/appointments">Appointment book</a></div></div>
<div id="board" class="board" style="padding:14px 0"></div></div>
@endsection
@push('scripts')<script src="/js/live.js"></script>@endpush
