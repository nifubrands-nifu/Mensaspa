<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentItem;
use App\Models\FeedbackItem;
use App\Models\OrderItem;
use App\Models\Room;
use App\Models\Section;
use App\Models\Staff;
use App\Models\TreatmentSession;
use Carbon\Carbon;

/**
 * How the spa is being used: which sections and rooms are busy, which treatments sell, which therapists are booked.
 * "Booked" is what the diary says; "used" is what the treatment timers actually recorded.
 */
class OperationsService
{
    private const LIVE = ['pending', 'booked', 'confirmed', 'checked_in', 'in_service', 'completed'];

    public function dayMinutes(): int
    {
        $o = explode(':', (string) setting('booking_open_time', '09:00'));
        $c = explode(':', (string) setting('booking_close_time', '20:00'));

        return max(60, ((int) $c[0] * 60 + (int) ($c[1] ?? 0)) - ((int) $o[0] * 60 + (int) ($o[1] ?? 0)));
    }

    private function days(Carbon $from, Carbon $to): int
    {
        return (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
    }

    private function apptItems(Carbon $from, Carbon $to)
    {
        return AppointmentItem::with(['appointment', 'room.section', 'service'])->whereBetween('starts_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->whereHas('appointment', fn ($q) => $q->whereIn('status', self::LIVE))->get();
    }

    private function sessions(Carbon $from, Carbon $to)
    {
        return TreatmentSession::with(['room', 'staff', 'service'])->whereIn('status', ['done', 'running'])->whereBetween('started_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get();
    }

    private function sessionMinutes(TreatmentSession $s): float
    {
        return $s->actual_seconds ? $s->actual_seconds / 60 : max(0, $s->started_at->diffInMinutes($s->ended_at ?? now()));
    }

    /** The section a paid treatment line belongs to: where the timer ran, else the booked room, else the service's usual section. */
    private function sectionOfLine(OrderItem $l, $sessions, $apptItems): ?int
    {
        $s = $sessions->get($l->id);
        $a = $l->appointment_item_id ? $apptItems->get($l->appointment_item_id) : null;

        return $s?->section_id ?? $s?->room?->section_id ?? $a?->room?->section_id ?? $l->service?->section_id;
    }

    /** @return array<int,array<string,mixed>> */
    public function sections(Carbon $from, Carbon $to): array
    {
        $days = $this->days($from, $to);
        $items = $this->apptItems($from, $to);
        $sess = $this->sessions($from, $to);
        $lines = OrderItem::with('service')->where('type', 'service')->whereHas('order', fn ($q) => $q->where('status', 'paid')->whereBetween('closed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]))->get();
        $sessByLine = TreatmentSession::with('room')->whereIn('order_item_id', $lines->pluck('id'))->get()->keyBy('order_item_id');
        $apptById = AppointmentItem::with('room')->whereIn('id', $lines->pluck('appointment_item_id')->filter())->get()->keyBy('id');
        $out = [];
        $secs = Section::orderBy('sort')->orderBy('name')->with(['rooms' => fn ($q) => $q->where('active', true)])->get();
        $secs->push(new Section(['id' => 0, 'name' => 'No section', 'color' => '#7A879E']));
        foreach ($secs as $sec) {
            $sid = (int) $sec->id;
            $rooms = $sid ? $sec->rooms : Room::where('active', true)->whereNull('section_id')->get();
            $cap = max(1, $rooms->count()) * $this->dayMinutes() * $days;
            $mine = $items->filter(fn ($i) => (int) ($i->room?->section_id ?? 0) === $sid && $i->room_id);
            $myLines = $lines->filter(fn ($l) => (int) ($this->sectionOfLine($l, $sessByLine, $apptById) ?? 0) === $sid);
            if (! $rooms->count() && ! $myLines->count()) {
                continue;
            }
            $booked = (float) $mine->sum('duration_min');
            $used = (float) $sess->filter(fn ($s) => (int) ($s->room?->section_id ?? $s->section_id ?? 0) === $sid)->sum(fn ($s) => $this->sessionMinutes($s));
            $busyNow = TreatmentSession::where('status', 'running')->whereIn('room_id', $rooms->pluck('id'))->distinct('room_id')->count('room_id');
            $svc = $myLines->groupBy('name')->map(fn ($g) => ['n' => (int) $g->sum('qty'), 'rev' => (int) $g->sum('line_cents')])->sortByDesc('n');
            $staff = $myLines->groupBy('staff_id')->map(fn ($g) => (int) $g->sum('qty'))->sortDesc();
            $out[] = [
                'id' => $sid, 'name' => $sec->name, 'color' => $sec->color, 'rooms' => $rooms->count(), 'busy_now' => $busyNow, 'booked_min' => (int) round($booked), 'used_min' => (int) round($used), 'capacity_min' => $cap,
                'booked_pct' => round($booked * 100 / $cap, 1), 'used_pct' => round($used * 100 / $cap, 1), 'bookings' => $mine->pluck('appointment_id')->unique()->count(), 'treatments' => (int) $myLines->sum('qty'),
                'revenue' => (int) $myLines->sum('line_cents'), 'top_service' => $svc->keys()->first(), 'top_services' => $svc->take(5)->all(), 'top_staff_id' => $staff->keys()->first(), 'staff_counts' => $staff->take(5)->all(),
            ];
        }

        return $out;
    }

    public function rooms(Carbon $from, Carbon $to): array
    {
        $days = $this->days($from, $to);
        $items = $this->apptItems($from, $to)->groupBy('room_id');
        $sess = $this->sessions($from, $to)->groupBy('room_id');
        $cap = $this->dayMinutes() * $days;
        $out = [];
        foreach (Room::with('section')->where('active', true)->orderBy('section_id')->orderBy('sort')->orderBy('name')->get() as $r) {
            $b = (float) ($items[$r->id] ?? collect())->sum('duration_min');
            $u = (float) ($sess[$r->id] ?? collect())->sum(fn ($s) => $this->sessionMinutes($s));
            $out[] = ['id' => $r->id, 'name' => $r->name, 'section' => $r->section?->name ?? '-', 'color' => $r->section?->color ?? '#7A879E', 'bookings' => ($items[$r->id] ?? collect())->count(), 'booked_min' => (int) $b, 'used_min' => (int) $u, 'booked_pct' => round($b * 100 / $cap, 1), 'used_pct' => round($u * 100 / $cap, 1)];
        }
        usort($out, fn ($a, $b) => $b['booked_pct'] <=> $a['booked_pct']);

        return $out;
    }

    /** Most booked and most sold treatments. */
    public function services(Carbon $from, Carbon $to): array
    {
        $booked = $this->apptItems($from, $to)->groupBy('service_id')->map(fn ($g) => ['n' => $g->count(), 'min' => (int) $g->sum('duration_min')]);
        $sold = OrderItem::where('type', 'service')->whereNotNull('service_id')->whereHas('order', fn ($q) => $q->where('status', 'paid')->whereBetween('closed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]))->get()->groupBy('service_id');
        $rows = [];
        foreach (\App\Models\Service::withTrashed()->with('section')->get() as $s) {
            $g = $sold[$s->id] ?? collect();
            if (! $g->count() && ! isset($booked[$s->id])) {
                continue;
            }
            $rows[] = ['id' => $s->id, 'name' => $s->name, 'section' => $s->section?->name ?? '-', 'booked' => (int) ($booked[$s->id]['n'] ?? 0), 'sold' => (int) $g->sum('qty'), 'revenue' => (int) $g->sum('line_cents'), 'minutes' => (int) ($booked[$s->id]['min'] ?? 0)];
        }
        usort($rows, fn ($a, $b) => $b['sold'] <=> $a['sold'] ?: $b['booked'] <=> $a['booked']);

        return $rows;
    }

    /** Who is booked most, and how full their diary is against the hours they work. */
    public function staff(Carbon $from, Carbon $to): array
    {
        $items = $this->apptItems($from, $to)->groupBy('staff_id');
        $av = app(AvailabilityService::class);
        $noshow = Appointment::whereBetween('starts_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->where('status', 'no_show')->pluck('id');
        $rate = FeedbackItem::where('kind', 'staff')->whereHas('feedback', fn ($q) => $q->whereBetween('submitted_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]))->selectRaw('staff_id, avg(rating) a')->groupBy('staff_id')->pluck('a', 'staff_id');
        $out = [];
        foreach (Staff::therapists()->orderBy('name')->get() as $s) {
            $g = $items[$s->id] ?? collect();
            $avail = 0;
            for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
                foreach ($av->windows($s, $d->copy()) as [$ws, $we]) {
                    $avail += (int) $ws->diffInMinutes($we);
                }
            }
            $b = (float) $g->sum('duration_min');
            $out[] = ['id' => $s->id, 'name' => $s->name, 'color' => $s->color, 'bookings' => $g->count(), 'booked_min' => (int) $b, 'avail_min' => $avail, 'util' => $avail ? round($b * 100 / $avail, 1) : 0, 'rating' => isset($rate[$s->id]) ? round((float) $rate[$s->id], 2) : null,
                'noshows' => $g->filter(fn ($i) => $noshow->contains($i->appointment_id))->count()];
        }
        usort($out, fn ($a, $b) => $b['bookings'] <=> $a['bookings']);

        return $out;
    }

    /** Percent of a section's room-time booked, by weekday and hour. */
    public function heat(Section $sec, Carbon $from, Carbon $to): array
    {
        $roomIds = $sec->rooms()->where('active', true)->pluck('id');
        $n = max(1, $roomIds->count());
        $items = AppointmentItem::whereIn('room_id', $roomIds)->whereBetween('starts_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->whereHas('appointment', fn ($q) => $q->whereIn('status', self::LIVE))->get();
        $mins = [];
        foreach ($items as $i) {
            for ($t = $i->starts_at->copy(); $t->lt($i->ends_at); $t->addMinutes(5)) {
                $k = $t->dayOfWeek.'-'.$t->hour;
                $mins[$k] = ($mins[$k] ?? 0) + 5;
            }
        }
        $weeks = [];
        for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
            $weeks[$d->dayOfWeek] = ($weeks[$d->dayOfWeek] ?? 0) + 1;
        }
        $open = (int) explode(':', (string) setting('booking_open_time', '09:00'))[0];
        $close = (int) explode(':', (string) setting('booking_close_time', '20:00'))[0];
        $grid = [];
        foreach ([1, 2, 3, 4, 5, 6, 0] as $dow) {
            for ($h = $open; $h < $close; $h++) {
                $cap = $n * 60 * max(1, $weeks[$dow] ?? 1);
                $grid[$dow][$h] = min(100, (int) round(($mins[$dow.'-'.$h] ?? 0) * 100 / $cap));
            }
        }

        return ['grid' => $grid, 'hours' => range($open, $close - 1)];
    }


    /**
     * Forward-looking booking projections for the selected date window.
     * Revenue is expected service revenue from active/future bookings, not paid revenue.
     * Cancelled and no-show appointments are excluded; Walk-in bookings are included
     * when they have been entered into the appointment diary.
     */
    public function projections(Carbon $from, Carbon $to): array
    {
        $items = AppointmentItem::with(['appointment', 'service.category', 'staff', 'room.section'])
            ->whereBetween('starts_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->whereHas('appointment', fn ($q) => $q->whereNotIn('status', ['cancelled', 'no_show']))
            ->get();

        $make = function ($key, $label) use ($items) {
            return $items->groupBy(fn ($i) => (string) ($key($i) ?? 0))
                ->map(function ($g, $id) use ($label) {
                    $first = $g->first();
                    return [
                        'id' => $id,
                        'name' => (string) ($label($first) ?: 'Unassigned'),
                        'bookings' => $g->pluck('appointment_id')->unique()->count(),
                        'services' => $g->count(),
                        'booked_min' => (int) $g->sum('duration_min'),
                        'expected_revenue' => (int) $g->sum('price_cents'),
                    ];
                })->sortByDesc('expected_revenue')->values()->all();
        };

        $total = (int) $items->sum('price_cents');
        return [
            'total_bookings' => $items->pluck('appointment_id')->unique()->count(),
            'service_count' => $items->count(),
            'booked_minutes' => (int) $items->sum('duration_min'),
            'expected_revenue' => $total,
            'by_staff' => $make(fn ($i) => $i->staff_id, fn ($i) => $i->staff?->name),
            'by_room' => $make(fn ($i) => $i->room_id, fn ($i) => $i->room?->name),
            'by_section' => $make(fn ($i) => $i->room?->section_id ?? $i->service?->section_id, fn ($i) => $i->room?->section?->name ?? $i->service?->section?->name),
            'by_service' => $make(fn ($i) => $i->service_id, fn ($i) => $i->service?->name ?? $i->name),
            'by_category' => $make(fn ($i) => $i->service?->category_id, fn ($i) => $i->service?->category?->name),
        ];
    }

    /** Right now, for the top of the page. */
    public function now(): array
    {
        $rooms = Room::where('active', true)->count();
        $busy = TreatmentSession::where('status', 'running')->whereNotNull('room_id')->distinct('room_id')->count('room_id');

        return ['rooms' => $rooms, 'busy' => $busy, 'running' => TreatmentSession::where('status', 'running')->count(), 'next_hour' => AppointmentItem::whereBetween('starts_at', [now(), now()->addHour()])->whereHas('appointment', fn ($q) => $q->whereIn('status', ['pending', 'booked', 'confirmed']))->count()];
    }
}
