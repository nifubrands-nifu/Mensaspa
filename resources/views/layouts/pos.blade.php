@extends('layouts.base')
@section('body')
<div class="pos-page">
  <div class="topbar">
    <a class="topbar__brand" href="/pos"><img src="/brand/logo-horizontal-dark.png" alt="MensaSpa"></a>
    <span class="grow"></span>
    @yield('topextra')
    <span class="who">{{ auth()->user()->name }}</span>
    @perm('reports.view')<a href="/admin">Back office</a>@endperm
    <form method="post" action="/logout" style="margin:0">@csrf<button class="linkbtn" style="color:var(--sage-500)">Lock</button></form>
  </div>
  @yield('content')
</div>
@endsection
