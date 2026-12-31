<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppointmentItem;
use App\Models\Section;
use App\Models\TreatmentSession;
use App\Services\OperationsService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OperationsController extends Controller
{
    public function __construct(private OperationsService $ops) {}

    private function range(Request $r): array
    {
        return match ($r->input('preset')) {
            'today' => [today(), today()],
            'week' => [now()->startOfWeek(), now()],
            'last30' => [now()->subDays(29)->startOfDay(), now()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            default => [$r->filled('from') ? Carbon::parse($r->input('from')) : now()->startOfMonth(), $r->filled('to') ? Carbon::parse($r->input('to')) : now()],
        };
    }

    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        return view('admin.operations.index', ['from' => $from, 'to' => $to, 'sections' => $this->ops->sections($from, $to), 'rooms' => $this->ops->rooms($from, $to), 'services' => $this->ops->services($from, $to), 'staff' => $this->ops->staff($from, $to), 'now' => $this->ops->now(), 'projections' => $this->ops->projections($from, $to)]);
    }

    public function section(Request $request, Section $section)
    {
        [$from, $to] = $this->range($request);
        $stat = collect($this->ops->sections($from, $to))->firstWhere('id', $section->id);
        $rooms = $section->rooms()->where('active', true)->get();
        $day = $request->filled('day') ? Carbon::parse($request->input('day')) : today();
        $blocks = AppointmentItem::with(['appointment', 'staff'])->whereIn('room_id', $rooms->pluck('id'))->whereBetween('starts_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])->whereHas('appointment', fn ($q) => $q->whereNotIn('status', ['cancelled', 'no_show']))->orderBy('starts_at')->get()->groupBy('room_id');

        return view('admin.operations.section', [
            's' => $section, 'stat' => $stat, 'rooms' => $rooms, 'blocks' => $blocks, 'day' => $day, 'from' => $from, 'to' => $to, 'heat' => $this->ops->heat($section, $from, $to),
            'recent' => TreatmentSession::with(['staff', 'room', 'service'])->where('section_id', $section->id)->latest('id')->limit(15)->get(), 'open' => (string) setting('booking_open_time', '09:00'), 'close' => (string) setting('booking_close_time', '20:00'),
        ]);
    }
}
