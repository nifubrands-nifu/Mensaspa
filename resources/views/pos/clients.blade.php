@extends('layouts.pos')
@section('title','Clients')
@section('content')
<div class="pos-body">
  <div class="row between" style="margin-bottom:16px"><h1 class="display">Clients</h1><div class="row"><a class="btn" href="/pos">Menu</a><button class="btn primary" id="newC">Add client</button></div></div>
  <input type="search" id="q" placeholder="Search by name, phone, email or card number" style="margin-bottom:14px">
  <div id="list" class="cards"></div>
</div>
@endsection
@push('scripts')
<script src="/js/clients.js"></script>
@endpush
