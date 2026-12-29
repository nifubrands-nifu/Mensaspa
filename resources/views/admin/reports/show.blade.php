@extends('layouts.admin')
@section('heading', $report['title'])
@section('actions')<a class="btn" href="{{ request()->fullUrlWithQuery(['format' => 'csv']) }}">Download CSV</a><a class="btn" href="{{ route('admin.reports') }}">All reports</a>@endsection
@section('content')
@if(!in_array($key, ['inventory']))
<form class="toolbar" method="get">
  @foreach(['today' => 'Today', 'yesterday' => 'Yesterday', 'week' => 'This week', 'last_month' => 'Last month', 'year' => 'This year'] as $p => $lab)<a class="btn sm" href="?preset={{ $p }}">{{ $lab }}</a>@endforeach
  <span style="flex:1"></span><input type="date" name="from" value="{{ $from->toDateString() }}" style="width:auto"><input type="date" name="to" value="{{ $to->toDateString() }}" style="width:auto"><button class="btn sm navy">Show</button>
</form>
<p class="muted">{{ $from->format('D j M Y') }} to {{ $to->format('D j M Y') }}</p>
@endif
<div class="tablewrap"><table class="t"><thead><tr>@foreach($report['columns'] as $k => $lab)<th class="{{ in_array($k, $report['money']) ? 'r' : '' }}">{{ $lab }}</th>@endforeach</tr></thead><tbody>
@forelse($report['rows'] as $row)<tr>@foreach($report['columns'] as $k => $lab)<td class="{{ in_array($k, $report['money']) ? 'r' : '' }}">@if(in_array($k, $report['money']) && is_numeric($row[$k] ?? null)){{ money($row[$k]) }}@else{{ $row[$k] ?? '' }}@endif</td>@endforeach</tr>
@empty<tr><td colspan="{{ count($report['columns']) }}" class="empty">No data for these dates.</td></tr>@endforelse</tbody>
@if($report['totals'])<tfoot><tr>@foreach($report['columns'] as $k => $lab)<td class="{{ in_array($k, $report['money']) ? 'r' : '' }}">@if(in_array($k, $report['money']) && is_numeric($report['totals'][$k] ?? null)){{ money($report['totals'][$k]) }}@else{{ $report['totals'][$k] ?? '' }}@endif</td>@endforeach</tr></tfoot>@endif</table></div>
@foreach($report['notes'] as $n)<p class="muted">{{ $n }}</p>@endforeach
@endsection
