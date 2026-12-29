@extends('layouts.admin')
@section('heading','Leaderboard')
@section('actions')<a class="btn" href="/display/leaderboard" target="_blank">Wall-screen view</a>@endsection
@section('content')<p class="muted">Earnings are commission, tips and service-charge shares. Refunds are already taken off. Show it on a wall screen: pair a device as "Wall screen" under Paired devices.</p><div id="lb"></div>@endsection
@push('scripts')<script src="/js/leaderboard.js"></script>@endpush
