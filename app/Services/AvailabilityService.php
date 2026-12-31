<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentItem;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceVariant;
use App\Models\Staff;
use App\Models\StaffTimeOff;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Who is free, when, and in which room. Used by the appointment book and by online booking, so both follow the same rules:
 * staff schedule (or business hours when none is set), time off, existing bookings with their clean-up buffer, and rooms.
 */
class AvailabilityService
{
    /** @return array<int,array{0:Carbon,1:Carbon}> */
    public function windows(Staff $staff, Carbon $day): array
    {
        $rows = $staff->schedules()->where('weekday', $day->dayOfWeek)->orderBy('starts_at')->get();
        if ($staff->schedules()->count() === 0) {
            return [[$this->at($day, (string) setting('booking_open_time', '09:00')), $this->at($day, (string) setting('booking_close_time', '20:00'))]];
        }

        return $rows->map(fn ($r) => [$this->at($day, $r->starts_at), $this->at($day, $r->ends_at)])->all();
    }

    private function at(Carbon $day, string $time): Carbon
    {
        return $day->copy()->startOfDay()->setTimeFromTimeString($time);
    }

    public function withinSchedule(Staff $staff, Carbon $start, Carbon $end): bool
    {
        foreach ($this->windows($staff, $start->copy()) as [$ws, $we]) {
            if ($start->greaterThanOrEqualTo($ws) && $end->lessThanOrEqualTo($we)) {
                return true;
            }
        }

        return false;
    }

    public function onTimeOff(Staff $staff, Carbon $start, Carbon $end): bool
    {
        return StaffTimeOff::where('staff_id', $staff->id)->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists();
    }

    private function buffer(AppointmentItem $i): int
    {
        return (int) ($i->service?->buffer_min ?? setting('booking_buffer_minutes', 10));
    }

    /** Existing bookings that overlap [start, end + buffer). */
    private function overlapping(string $column, int $id, Carbon $start, Carbon $end, ?int $ignoreAppointment): Collection
    {
        $q = AppointmentItem::with('service', 'appointment')->where($column, $id)
            ->where('starts_at', '<', $end->copy()->addMinutes(90))   // wide net; exact test below
            ->where('ends_at', '>', $start->copy()->subMinutes(90))
            ->whereHas('appointment', fn ($a) => $a->whereIn('status', Appointment::ACTIVE));
        if ($ignoreAppointment) {
            $q->where('appointment_id', '!=', $ignoreAppointment);
        }

        return $q->get()->filter(function (AppointmentItem $i) use ($start, $end) {
            $busyEnd = $i->ends_at->copy()->addMinutes($this->buffer($i));

            return $i->starts_at->lt($end) && $busyEnd->gt($start);
        });
    }

    public function staffFree(Staff $staff, Carbon $start, Carbon $end, ?int $ignoreAppointment = null, bool $checkSchedule = true): bool
    {
        if ($checkSchedule && ! $this->withinSchedule($staff, $start, $end)) {
            return false;
        }
        if ($this->onTimeOff($staff, $start, $end)) {
            return false;
        }

        return $this->overlapping('staff_id', $staff->id, $start, $end, $ignoreAppointment)->isEmpty();
    }

    public function roomFree(Room $room, Carbon $start, Carbon $end, ?int $ignoreAppointment = null): bool
    {
        return $this->overlapping('room_id', $room->id, $start, $end, $ignoreAppointment)->isEmpty();
    }

    /** Therapists who can do this service (all active therapists when nobody is tied to it). */
    public function qualified(Service $service, bool $onlineOnly = false): Collection
    {
        $q = Staff::therapists();
        if ($onlineOnly) {
            $q->where('bookable_online', true);
        }
        if ($service->staff()->exists()) {
            $q->whereIn('id', $service->staff()->pluck('staff.id'));
        }

        return $q->orderBy('name')->get();
    }

    public function roomMatchesService(Service $service, Room $room): bool
    {
        if (! $room->active) return false;
        if ($service->room_id && (int) $service->room_id !== (int) $room->id) return false;
        if ($service->section_id && (int) $service->section_id !== (int) $room->section_id) return false;
        if ($service->room_type && $service->room_type !== $room->type) return false;
        return $this->needsRoom($service);
    }

    public function pickRoom(Service $service, Carbon $start, Carbon $end, ?int $ignoreAppointment = null): ?Room
    {
        if ($service->room_id) {
            $room = Room::where('active', true)->find($service->room_id);

            return $room && $this->roomFree($room, $start, $end, $ignoreAppointment) ? $room : null;
        }
        if ($service->section_id) {
            foreach (Room::where('active', true)->where('section_id', $service->section_id)->orderBy('sort')->orderBy('name')->get() as $room) {
                if ($this->roomFree($room, $start, $end, $ignoreAppointment) && ! \App\Models\TreatmentSession::where('room_id', $room->id)->where('status', 'running')->where('started_at', '<', $end)->where('planned_end_at', '>', $start)->exists()) {
                    return $room;
                }
            }

            return null;
        }
        if ($service->room_type) {
            foreach (Room::where('active', true)->where('type', $service->room_type)->orderBy('name')->get() as $room) {
                if ($this->roomFree($room, $start, $end, $ignoreAppointment)) {
                    return $room;
                }
            }

            return null;
        }

        return null;   // no room needed
    }

    public function needsRoom(Service $s): bool
    {
        return (bool) ($s->room_id || $s->room_type || $s->section_id);
    }

    public function duration(Service $s, ?ServiceVariant $v): int
    {
        return (int) ($v?->duration_min ?? $s->duration_min);
    }

    /**
     * Try to place a list of services back to back starting at $start.
     * $wanted: [['service_id'=>, 'variant_id'=>?, 'staff_id'=>? (null = any)]]. Returns a plan or null when it does not fit.
     *
     * @return array<int,array{service:Service,variant:?ServiceVariant,staff:Staff,room:?Room,start:Carbon,end:Carbon,price:int,duration:int}>|null
     */
    public function plan(array $wanted, Carbon $start, bool $online = false, ?int $ignoreAppointment = null, bool $checkSchedule = true): ?array
    {
        $cursor = $start->copy();
        $plan = [];
        $usedStaff = [];
        foreach ($wanted as $w) {
            $service = Service::where('active', true)->find($w['service_id']);
            if (! $service) {
                return null;
            }
            $variant = ! empty($w['variant_id']) ? ServiceVariant::where('service_id', $service->id)->find($w['variant_id']) : null;
            $dur = $this->duration($service, $variant);
            $end = $cursor->copy()->addMinutes($dur);

            $qualified = $this->qualified($service, $online);
            $candidates = ! empty($w['staff_id'])
                ? $qualified->where('id', (int) $w['staff_id'])->values()
                : $qualified;
            $chosen = null;
            // prefer someone not already used earlier in this visit only when it keeps the visit simple: first free person wins
            foreach ($candidates as $c) {
                $clash = collect($usedStaff)->contains(fn ($u) => $u['id'] === $c->id && $u['end']->gt($cursor));
                if (! $clash && $this->staffFree($c, $cursor, $end, $ignoreAppointment, $checkSchedule)) {
                    $chosen = $c;
                    break;
                }
            }
            if (! $chosen) {
                return null;
            }
            $room = null;
            if ($this->needsRoom($service)) {
                $room = $this->pickRoom($service, $cursor, $end, $ignoreAppointment);
                if (! $room) {
                    return null;
                }
            }
            $price = $variant ? (int) $variant->price_cents : (int) $service->price_cents;
            if (! $variant) {
                $own = $chosen->services()->where('services.id', $service->id)->first()?->pivot?->price_cents;
                $price = $own !== null ? (int) $own : $price;
            }
            $plan[] = ['service' => $service, 'variant' => $variant, 'staff' => $chosen, 'room' => $room, 'start' => $cursor->copy(), 'end' => $end, 'price' => $price, 'duration' => $dur];
            $usedStaff[] = ['id' => $chosen->id, 'end' => $end->copy()->addMinutes((int) $service->buffer_min)];
            $cursor = $end->copy();
        }

        return $plan;
    }

    /** Free start times on a day for online booking or the book's "find a slot". */
    public function slots(array $wanted, Carbon $day, bool $online = true): array
    {
        $step = max(5, (int) setting('booking_slot_minutes', 30));
        $open = $this->at($day, (string) setting('booking_open_time', '09:00'));
        $close = $this->at($day, (string) setting('booking_close_time', '20:00'));
        $earliest = now()->addHours($online ? (int) setting('booking_lead_hours', 2) : 0);
        $out = [];
        for ($t = $open->copy(); $t->lt($close); $t->addMinutes($step)) {
            if ($t->lt($earliest)) {
                continue;
            }
            $plan = $this->plan($wanted, $t, $online);
            if ($plan) {
                $last = end($plan);
                if ($last['end']->gt($close)) {
                    continue;
                }
                $out[] = ['time' => $t->format('H:i'), 'staff' => collect($plan)->map(fn ($p) => ['id' => $p['staff']->id, 'name' => $p['staff']->name])->all()];
            }
        }

        return $out;
    }
}
