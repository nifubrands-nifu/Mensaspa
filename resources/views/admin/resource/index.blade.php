@extends('layouts.admin')
@section('heading', $r->title())
@section('actions')<a class="btn primary" href="{{ route('admin.resource.create', $slug) }}">Add {{ strtolower($r->singular()) }}</a>@endsection
@section('content')
@if($r->help())<p class="muted" style="max-width:760px">{{ $r->help() }}</p>@endif
<form class="toolbar" method="get"><input type="search" name="q" value="{{ $term }}" placeholder="Search"><button class="btn sm">Search</button>@if($term)<a class="btn sm ghost" href="?">Clear</a>@endif
  @if($slug==='expenses')<a class="btn sm" href="?status=pending">Waiting for approval</a>@endif</form>
<div class="tablewrap"><table class="t"><thead><tr>@foreach($r->columns() as $c)<th>{{ $c['label'] }}</th>@endforeach<th></th></tr></thead><tbody>
@forelse($rows as $row)
<tr>@foreach($r->columns() as $c)<td>{!! \App\Support\Cell::render($row, $c) !!}</td>@endforeach
<td class="r nowrap">
  @foreach($r->rowLinks() as $l)<a class="btn sm" href="{{ route($l['route'], $row->id) }}">{{ $l['label'] }}</a>@endforeach
  @if($slug==='expenses' && $row->status==='pending' && auth()->user()->hasPerm('expenses.approve'))
    <form method="post" action="{{ route('admin.resource.index','expenses') }}/{{ $row->id }}/approve" style="display:inline">@csrf<button class="btn sm green">Approve</button></form>
    <form method="post" action="{{ route('admin.resource.index','expenses') }}/{{ $row->id }}/reject" style="display:inline">@csrf<button class="btn sm danger">Reject</button></form>
  @endif
  <a class="btn sm" href="{{ route('admin.resource.edit', [$slug, $row->id]) }}">Edit</a>
</td></tr>
@empty<tr><td colspan="{{ count($r->columns()) + 1 }}" class="empty">Nothing here yet.</td></tr>@endforelse
</tbody></table></div>
{{ $rows->links() }}
@endsection
