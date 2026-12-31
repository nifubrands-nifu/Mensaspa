@extends('layouts.admin')
@section('heading','Operations: sections, rooms and bookings')
@section('actions')
<a class="btn" href="{{ route('pos.live') }}">Live room board</a>
@endsection
@section('content')
<form class="toolbar" method="get">@foreach(['today'=>'Today','week'=>'This week','last30'=>'Last 30 days','last_month'=>'Last month'] as $p=>$l)<a class="btn sm" href="?preset={{ $p }}">{{ $l }}</a>@endforeach<span class="grow"></span><input type="date" name="from" value="{{ $from->toDateString() }}" style="width:auto"><input type="date" name="to" value="{{ $to->toDateString() }}" style="width:auto"><button class="btn sm navy">Show</button></form>
<div class="stats"><div class="stat"><div class="label">Rooms in use now</div><div class="v">{{ $now['busy'] }} / {{ $now['rooms'] }}</div></div><div class="stat"><div class="label">Treatments running</div><div class="v">{{ $now['running'] }}</div></div><div class="stat"><div class="label">Starting in the next hour</div><div class="v">{{ $now['next_hour'] }}</div></div></div>
<h3 class="display" style="margin:8px 0 10px">Sections</h3>
<div class="cards">@foreach($sections as $s)<a class="tcard" style="border-top:5px solid {{ $s['color'] }};text-decoration:none;color:inherit" href="{{ $s['id'] ? route('admin.operations.section',$s['id']) : '#' }}"><div class="row between"><b>{{ $s['name'] }}</b><span class="chip {{ $s['busy_now'] ? 'chip-blue' : '' }}">{{ $s['busy_now'] }}/{{ $s['rooms'] }} in use</span></div>
<div class="muted" style="margin:6px 0">{{ $s['bookings'] }} bookings · {{ $s['treatments'] }} treatments · {{ money($s['revenue']) }}</div>
<div class="label">Booked {{ $s['booked_pct'] }}%</div><div style="height:8px;background:var(--cream-100);border-radius:4px;margin:3px 0 8px"><i style="display:block;height:100%;width:{{ min(100,$s['booked_pct']) }}%;background:{{ $s['color'] }};border-radius:4px"></i></div>
<div class="label">Actually used (timers) {{ $s['used_pct'] }}%</div><div style="height:8px;background:var(--cream-100);border-radius:4px;margin:3px 0"><i style="display:block;height:100%;width:{{ min(100,$s['used_pct']) }}%;background:var(--navy-900);border-radius:4px"></i></div>
@if($s['top_service'])<div class="muted" style="margin-top:6px">Top: {{ $s['top_service'] }}</div>@endif</a>@endforeach</div>
<div class="cols" style="margin-top:22px"><div><h3 class="display" style="margin-bottom:8px">Most utilised rooms</h3><div class="tablewrap"><table class="t"><thead><tr><th>Room</th><th>Section</th><th class="r">Bookings</th><th class="r">Booked</th><th class="r">Used</th></tr></thead><tbody>@foreach(array_slice($rooms,0,12) as $r)<tr><td>{{ $r['name'] }}</td><td><i class="swatch" style="background:{{ $r['color'] }}"></i> {{ $r['section'] }}</td><td class="r">{{ $r['bookings'] }}</td><td class="r">{{ $r['booked_pct'] }}%</td><td class="r">{{ $r['used_pct'] }}%</td></tr>@endforeach</tbody></table></div></div>
<div><h3 class="display" style="margin-bottom:8px">Top services</h3><div class="tablewrap"><table class="t"><thead><tr><th>Service</th><th class="r">Booked</th><th class="r">Sold</th><th class="r">Revenue</th></tr></thead><tbody>@foreach(array_slice($services,0,12) as $r)<tr><td>{{ $r['name'] }}<div class="muted">{{ $r['section'] }}</div></td><td class="r">{{ $r['booked'] }}</td><td class="r">{{ $r['sold'] }}</td><td class="r">{{ money($r['revenue']) }}</td></tr>@endforeach</tbody></table></div></div></div>
<h3 class="display" style="margin:22px 0 8px">Most booked therapists</h3><div class="tablewrap"><table class="t"><thead><tr><th>Therapist</th><th class="r">Bookings</th><th class="r">Booked hours</th><th class="r">Diary full</th><th class="r">No-shows</th><th class="r">Rating</th></tr></thead><tbody>@foreach($staff as $r)<tr><td><i class="swatch" style="background:{{ $r['color'] }}"></i> {{ $r['name'] }}</td><td class="r"><b>{{ $r['bookings'] }}</b></td><td class="r">{{ round($r['booked_min']/60,1) }}</td><td class="r">{{ $r['util'] }}%</td><td class="r">{{ $r['noshows'] }}</td><td class="r">{{ $r['rating'] ? $r['rating'].' ★' : '-' }}</td></tr>@endforeach</tbody></table></div>
<p class="muted" style="margin-top:12px">Downloads: <a href="{{ route('admin.reports.show','ops_sections') }}">sections</a> · <a href="{{ route('admin.reports.show','ops_rooms') }}">rooms</a> · <a href="{{ route('admin.reports.show','ops_services') }}">services</a> · <a href="{{ route('admin.reports.show','ops_staff') }}">therapists</a></p>

<style>
.operations-projections .projection-table{min-width:620px}
.operations-projections .projection-panel{min-width:0}
.operations-projections .projection-panel h3{line-height:1.25;min-height:2.5em}
@media(max-width:700px){.operations-projections .stats{grid-template-columns:repeat(2,minmax(0,1fr))}.operations-projections .stat{padding:12px}.operations-projections .stat .v{font-size:21px;overflow-wrap:anywhere}}
</style>
<div class="operations-projections">
<h3 class="display" style="margin:24px 0 8px">Booking projections & expected revenue</h3>
<p class="muted">Forecast for the selected date range, based on active diary bookings. Cancelled and no-show appointments are excluded. These are expected service sales, not collected payments.</p>
<div class="stats">
  <div class="stat"><div class="label">Expected revenue</div><div class="v">{{ money($projections['expected_revenue']) }}</div></div>
  <div class="stat"><div class="label">Bookings in diary</div><div class="v">{{ $projections['total_bookings'] }}</div></div>
  <div class="stat"><div class="label">Booked treatments</div><div class="v">{{ $projections['service_count'] }}</div></div>
  <div class="stat"><div class="label">Booked hours</div><div class="v">{{ round($projections['booked_minutes']/60,1) }}</div></div>
</div>
<div class="cols" style="margin-top:16px">
@foreach(['by_staff'=>'Expected revenue by staff','by_room'=>'Expected revenue by room','by_section'=>'Expected revenue by section','by_service'=>'Expected revenue by service','by_category'=>'Expected revenue by service category'] as $key=>$heading)
<div class="projection-panel"><h3 class="display" style="margin:0 0 8px">{{ $heading }}</h3><div class="tablewrap"><table class="t projection-table"><thead><tr><th>Name</th><th class="r">Bookings</th><th class="r">Treatments</th><th class="r">Hours</th><th class="r">Expected revenue</th></tr></thead><tbody>
@forelse($projections[$key] as $row)<tr><td>{{ $row['name'] }}</td><td class="r">{{ $row['bookings'] }}</td><td class="r">{{ $row['services'] }}</td><td class="r">{{ round($row['booked_min']/60,1) }}</td><td class="r"><b>{{ money($row['expected_revenue']) }}</b></td></tr>
@empty<tr><td colspan="5" class="muted">No bookings in this date range.</td></tr>@endforelse
</tbody></table></div></div>
@endforeach
</div>
</div>

@endsection
