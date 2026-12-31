<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Appointment;
use App\Models\AppointmentItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Room;
use App\Models\Service;
use App\Models\Staff;
use App\Models\TreatmentSession;
use App\Services\Comms\CommsService;
use Illuminate\Support\Facades\DB;

/**
 * The clock on a treatment. Start puts the guest in a room and starts counting down; the therapist is warned before time is up;
 * extra time is added to the bill as its own line (so commission follows it); Stop records how long it really took.
 */
class SessionService
{
    public function __construct(private OrderService $orders, private CommsService $comms) {}

    public function forItem(OrderItem $it): ?TreatmentSession
    {
        return TreatmentSession::where('order_item_id', $it->id)->first();
    }

    public function start(OrderItem $item, Staff $by, ?int $roomId = null): TreatmentSession
    {
        return DB::transaction(function () use ($item, $by, $roomId) {
            $item = OrderItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $order = Order::findOrFail($item->order_id);
            if ($item->type !== 'service' || ! in_array($order->status, ['open', 'held'], true)) {
                throw new ApiException('Only a treatment on an open ticket can be started.', 'SESSION_STATE');
            }
            if ($this->forItem($item)) {
                throw new ApiException('This treatment has already been started.', 'SESSION_STATE');
            }
            $svc = $item->service_id ? Service::withTrashed()->find($item->service_id) : null;
            $mins = (int) ($item->duration_min ?: $svc?->duration_min ?: 60);
            $aItem = $item->appointment_item_id ? AppointmentItem::with('service')->find($item->appointment_item_id) : null;
            $roomId ??= $aItem?->room_id;
            if ($svc && $svc->staff()->exists() && ! $svc->staff()->where('staff.id', $item->staff_id)->exists()) {
                throw new ApiException('This therapist is not qualified for the selected service.', 'STAFF_SERVICE', 409);
            }
            $room = $roomId ? Room::where('active', true)->findOrFail($roomId) : null;
            if ($svc && $room && app(AvailabilityService::class)->needsRoom($svc) && ! app(AvailabilityService::class)->roomMatchesService($svc, $room)) {
                throw new ApiException('This room does not match the service room, room type or section requirement.', 'ROOM_SERVICE', 409);
            }
            if ($svc && app(AvailabilityService::class)->needsRoom($svc) && ! $room) {
                throw new ApiException('Choose a compatible room before starting this treatment.', 'ROOM_REQUIRED', 422);
            }
            if ($aItem && $aItem->room_id && (int) $aItem->room_id !== (int) $room?->id) {
                throw new ApiException('This appointment is assigned to a different room. Change the booking room first.', 'BOOKED_ROOM_MISMATCH', 409);
            }
            if ($room) {
                $busy = TreatmentSession::where('room_id', $room->id)->where('status', 'running')->with('staff')->first();
                if ($busy) {
                    throw new ApiException($room->name.' is in use ('.($busy->staff?->name ?? 'a session').' until '.$busy->planned_end_at->format('H:i').').', 'ROOM_BUSY', 409);
                }
            }
            if ($room && ! $aItem?->room_id && $item->appointment_item_id === null) {
                // walk-in in a chosen room: nothing to compare with
            }
            $s = TreatmentSession::create([
                'order_item_id' => $item->id, 'order_id' => $order->id, 'appointment_item_id' => $aItem?->id, 'service_id' => $item->service_id, 'staff_id' => $item->staff_id,
                'room_id' => $room?->id, 'section_id' => $room?->section_id ?? $svc?->section_id, 'status' => 'running', 'planned_minutes' => $mins, 'started_at' => now(),
                'planned_end_at' => now()->addMinutes($mins), 'started_by' => $by->id,
            ]);
            if ($order->appointment_id) {
                Appointment::whereKey($order->appointment_id)->whereIn('status', ['checked_in', 'confirmed', 'booked'])->update(['status' => 'in_service']);
            }
            AuditLogger::log('session_started', $s, ['room' => $room?->name, 'minutes' => $mins], $by->id);

            return $s;
        });
    }

    public function stop(TreatmentSession $s, Staff $by): TreatmentSession
    {
        if (! $s->isRunning()) {
            return $s;
        }
        $s->update(['status' => 'done', 'ended_at' => now(), 'actual_seconds' => max(0, (int) $s->started_at->diffInSeconds(now())), 'stopped_by' => $by->id, 'extension_requested_steps' => null]);
        AuditLogger::log('session_stopped', $s, ['minutes' => (int) round($s->actual_seconds / 60), 'planned' => $s->planned_minutes + $s->extra_minutes], $by->id);

        return $s;
    }

    /** Stop every running treatment on a ticket (before it is paid). */
    public function stopAll(Order $order, Staff $by): int
    {
        $n = 0;
        foreach (TreatmentSession::where('order_id', $order->id)->where('status', 'running')->get() as $s) {
            $this->stop($s, $by);
            $n++;
        }

        return $n;
    }

    public function stepsPrice(Service $svc, OrderItem $item, int $steps): int
    {
        $step = max(5, (int) $svc->extension_step_min);
        if ($svc->extension_price_cents !== null) {
            return (int) $svc->extension_price_cents * $steps;
        }
        $base = max(1, (int) ($item->duration_min ?: $svc->duration_min));

        return (int) round(((int) $item->unit_price_cents) * ($step * $steps) / $base);
    }

    /** Add time. The next booking for this therapist or room may be in the way: that needs $force (and a supervisor's say). */
    public function extend(TreatmentSession $s, int $steps, Staff $by, bool $force = false): TreatmentSession
    {
        if (! $s->isRunning()) {
            throw new ApiException('This treatment has finished.', 'SESSION_STATE');
        }
        $steps = max(1, min(8, $steps));
        $item = OrderItem::findOrFail($s->order_item_id);
        $svc = Service::withTrashed()->find($s->service_id);
        if (! $svc || ! $svc->allow_extension) {
            throw new ApiException('Time cannot be added to this treatment.', 'NO_EXTENSION');
        }
        $step = max(5, (int) $svc->extension_step_min);
        $add = $step * $steps;
        $newEnd = $s->planned_end_at->copy()->addMinutes($add);

        $clash = AppointmentItem::with('appointment')->where('id', '!=', (int) $s->appointment_item_id)->whereHas('appointment', fn ($q) => $q->whereIn('status', ['pending', 'booked', 'confirmed']))
            ->where('starts_at', '<', $newEnd->copy()->addMinutes((int) ($svc->buffer_min ?? 0)))->where('starts_at', '>=', $s->planned_end_at->copy()->subMinutes(1))
            ->where(fn ($q) => $q->where('staff_id', $s->staff_id)->when($s->room_id, fn ($w) => $w->orWhere('room_id', $s->room_id)))->orderBy('starts_at')->first();
        if ($clash && ! $force) {
            throw new ApiException('The next booking ('.$clash->appointment?->customer_name.' at '.$clash->starts_at->format('H:i').') is in the way. Add the time anyway?', 'EXTENSION_CONFLICT', 409, ['next_at' => $clash->starts_at->format('H:i')]);
        }
        if ($clash) {
            app(ApprovalService::class)->check($by, 'sessions.extend', false, 'Running over the next booking at '.$clash->starts_at->format('H:i'));
        }

        $price = $this->stepsPrice($svc, $item, $steps);
        $this->orders->edit(Order::findOrFail($s->order_id), function (Order $o) use ($item, $svc, $price, $add) {
            $o->items()->create([
                'type' => 'service', 'service_id' => $svc->id, 'name' => $svc->name.': extra '.$add.' min', 'qty' => 1, 'unit_price_cents' => $price, 'tax_exempt' => $item->tax_exempt,
                'staff_id' => $item->staff_id, 'duration_min' => 0, 'note' => 'Extra time on '.$item->name,
            ]);
        });
        $s->update(['extra_minutes' => (int) $s->extra_minutes + $add, 'planned_end_at' => $newEnd, 'reminder_sent_at' => null, 'due_alert_sent_at' => null, 'extension_requested_steps' => null, 'extension_requested_at' => null, 'extension_requested_by' => null]);
        if ($s->appointment_item_id && ($ai = AppointmentItem::find($s->appointment_item_id))) {
            $ai->update(['ends_at' => $ai->ends_at->copy()->addMinutes($add)]);
            Appointment::whereKey($ai->appointment_id)->update(['ends_at' => $ai->ends_at]);
        }
        AuditLogger::log('session_extended', $s, ['minutes' => $add, 'price' => $price, 'forced' => (bool) $clash], $by->id);

        return $s->fresh();
    }

    /** A therapist who may not add time themselves asks; the front desk sees it on the live board. */
    public function requestExtension(TreatmentSession $s, int $steps, Staff $by): TreatmentSession
    {
        if (! $s->isRunning()) {
            throw new ApiException('This treatment has finished.', 'SESSION_STATE');
        }
        $s->update(['extension_requested_steps' => max(1, min(8, $steps)), 'extension_requested_by' => $by->id, 'extension_requested_at' => now()]);
        try {
            $this->comms->toManagers('extension_requested', 'sessions.approve', ['staff_name' => '', 'therapist' => $by->name, 'client' => (string) ($s->order?->customer?->name ?? 'the guest'), 'room' => (string) ($s->room?->name ?? ''), 'minutes' => (string) ($steps * (int) ($s->service?->extension_step_min ?? 15))]);
        } catch (\Throwable $e) {
            report($e);
        }

        return $s;
    }

    public function dismissRequest(TreatmentSession $s): void
    {
        $s->update(['extension_requested_steps' => null, 'extension_requested_at' => null, 'extension_requested_by' => null]);
    }

    /** Everything running now, with the countdown, for the live board and the staff phone. */
    public function live(): array
    {
        return TreatmentSession::with(['staff', 'room.section', 'section', 'service', 'order.customer', 'item.usages.product'])->where('status', 'running')->orderBy('planned_end_at')->get()->map->toLite()->all();
    }

    /** Scheduler: warn the therapist before time is up, and again when it is. */
    public function remind(): int
    {
        $n = 0;
        foreach (TreatmentSession::with(['staff', 'service', 'room', 'order.customer'])->where('status', 'running')->get() as $s) {
            $left = (int) now()->diffInMinutes($s->planned_end_at, false);
            $warn = (int) ($s->service?->reminder_min ?? 10);
            $vars = ['staff_name' => $s->staff?->name, 'client' => (string) ($s->order?->customer?->name ?? 'your guest'), 'service' => (string) $s->service?->name, 'room' => (string) ($s->room?->name ?? ''), 'minutes' => (string) max(0, $left), 'time' => $s->planned_end_at->format('H:i')];
            try {
                if ($left <= $warn && $left > 0 && ! $s->reminder_sent_at) {
                    $s->update(['reminder_sent_at' => now()]);
                    $this->comms->toPhone('session_ending', 'staff', $s->staff?->phone, $vars, $s->staff);
                    $n++;
                } elseif ($left <= 0 && ! $s->due_alert_sent_at) {
                    $s->update(['due_alert_sent_at' => now()]);
                    $this->comms->toPhone('session_due', 'staff', $s->staff?->phone, $vars, $s->staff);
                    $n++;
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $n;
    }

    /** Rooms grouped by section, each with who is in it right now. */
    public function roomBoard(): array
    {
        $running = TreatmentSession::with(['staff', 'service', 'order.customer'])->where('status', 'running')->whereNotNull('room_id')->get()->keyBy('room_id');
        $next = AppointmentItem::with('appointment')->whereNotNull('room_id')->where('starts_at', '>=', now())->where('starts_at', '<', now()->addHours(3))->whereHas('appointment', fn ($q) => $q->whereIn('status', ['pending', 'booked', 'confirmed']))->orderBy('starts_at')->get()->groupBy('room_id');
        $out = [];
        foreach (\App\Models\Section::where('active', true)->orderBy('sort')->orderBy('name')->with(['rooms' => fn ($q) => $q->where('active', true)])->get() as $sec) {
            $out[] = ['id' => $sec->id, 'name' => $sec->name, 'color' => $sec->color, 'rooms' => $sec->rooms->map(fn ($r) => $this->roomCard($r, $running, $next))->values()->all()];
        }
        $loose = Room::where('active', true)->whereNull('section_id')->orderBy('name')->get();
        if ($loose->isNotEmpty()) {
            $out[] = ['id' => 0, 'name' => 'Other rooms', 'color' => '#7A879E', 'rooms' => $loose->map(fn ($r) => $this->roomCard($r, $running, $next))->values()->all()];
        }

        return $out;
    }

    private function roomCard(Room $r, $running, $next): array
    {
        $s = $running[$r->id] ?? null;
        $n = ($next[$r->id] ?? collect())->first();

        return [
            'id' => $r->id, 'name' => $r->name, 'busy' => (bool) $s, 'session' => $s?->toLite(),
            'next' => $n ? ['at' => $n->starts_at->format('H:i'), 'client' => $n->appointment?->customer_name, 'service' => $n->name] : null,
        ];
    }
}
