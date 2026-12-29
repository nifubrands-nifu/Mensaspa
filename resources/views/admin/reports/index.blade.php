@extends('layouts.admin')
@section('heading','Reports')
@section('content')
<div class="cards">@foreach($list as $k => $v)<a class="tcard" href="{{ route('admin.reports.show', $k) }}" style="text-decoration:none;color:inherit"><b>{{ $v[0] }}</b><div class="muted" style="margin-top:6px">Open, filter by date, download CSV</div></a>@endforeach</div>
@endsection
