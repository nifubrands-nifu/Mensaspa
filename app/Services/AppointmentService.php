<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AppointmentService
{
    public function __construct(private AvailabilityService $availability, private Notifier $notifier, private LoyaltyService $loyalty) {}

    /** Find a client by phone (last 9 digits) or email, or create one. */
    public function customerFor(array $d): ?Customer
    {
        if (! empty($d['customer_id'])) {
            return Customer::find($d['customer_id']);
        }
        $phone = trim((string) ($d['customer_phone'] ?? ''));
        $email = trim((string) ($d['customer_email'] ?? ''));
        $name = trim((string) ($d['customer_name'] ?? ''));
        $c = null;
        $digits = preg_replace('/\D+/', '', $phone);
        if (strlen($digits) >= 7) {
            $c = Customer::where('phone', 'like', '%'.substr($digits, -9))->first();
        }
        if (! $c && $email !== '') {
            $c = Customer::where('email', $email)->first();
        }
        if (! $c && $name !== '') {
            $c = Customer::create([
                'name' => $name, 'phone' => $phone ?: null, 'email' => $email ?: null, 'source' => $d['source'] ?? 'booking',
                'card_number' => LoyaltyService::newCardNumber(), 'marketing_opt_in' => (bool) ($d['marketing_opt_in'] ?? false), 'whatsapp_opt_in' => (bool) ($d['whatsapp_opt_in'] ?? false),
            ]);
            $this->loyalty->signupBonus($c);
        } elseif ($c && ! empty($d['whatsapp_opt_in']) && ! $c->whatsapp_opt_in) {
            $c->update(['whatsapp_opt_in' => true]);
        }

        return $c;
    }

    /**
     * Create a booking. $d: customer_id|customer_name/phone/email, starts_at, items[{service_id, variant_id?, staff_id?}], notes, any_staff.
     * Staff and rooms are checked under a lock so two desks cannot book the same therapist at once.
     */
    public function create(array $d, ?Staff $by = null, string $source = 'pos', bool $checkSchedule = true): Appointment
    {
        $items = $d['items'] ?? [];
        if (! $items) {
            throw new ApiException('Choose at least one service.', 'NO_SERVICE');
        }
        $start = Carbon::parse($d['starts_at']);
        $online = $source === 'online';
        if ($online) {
            if ($start->lt(now()->addHours((int) setting('booking_lead_hours', 2)))) {
                throw new ApiException('Please book at least '.setting('booking_lead_hours', 2).' hours ahead.', 'LEAD_TIME');
            }
            if ($start->gt(now()->addDays((int) setting('booking_max_days_ahead', 60)))) {
                throw new ApiException('That date is too far ahead.', 'TOO_FAR');
            }
        }

        return DB::transaction(function () use ($d, $items, $start, $by, $source, $online, $checkSchedule) {
            // Serialize everyone who might be booked: lock the staff rows involved (or all therapists for "any").
            $ids = collect($items)->pluck('staff_id')->filter()->all();
            Staff::therapists()->when($ids, fn ($q) => $q->whereIn('id', $ids))->lockForUpdate()->get();

            $plan = null;
            if (! empty($d['manual_times'])) {
                $plan = $this->manualPlan($items, $d['manual_times'], $checkSchedule);
            } else {
                $plan = $this->availability->plan($items, $start, $online, null, $checkSchedule);
            }
            if (! $plan) {
                throw new ApiException('That time is no longer free. Please pick another.', 'SLOT_TAKEN', 409);
            }

            $customer = $this->customerFor($d + ['source' => $source]);
            $total = collect($plan)->sum('price');
            $deposit = 0;
            if ($online) {
                $pct = (float) setting('booking_deposit_percent', 0);
                if (setting('booking_deposit_required', false) && $pct <= 0) { $pct = 20.0; }
                $deposit = (int) collect($plan)->sum(fn ($p) => (int) $p['service']->deposit_cents);
                if ($deposit === 0 && $pct > 0) {
                    $deposit = (int) round($total * $pct / 100);
                }
            } elseif (! empty($d['deposit_cents'])) {
                $deposit = (int) $d['deposit_cents'];
            }
            $status = $deposit > 0 ? 'pending' : ($online && ! setting('booking_auto_confirm') ? 'booked' : ($online ? 'confirmed' : 'booked'));

            $a = Appointment::create([
                'ref' => Appointment::newRef(), 'token' => Str::random(32),
                'customer_id' => $customer?->id,
                'customer_name' => $customer?->name ?? (string) ($d['customer_name'] ?? 'Walk-in'),
                'customer_phone' => $customer?->phone ?? ($d['customer_phone'] ?? null),
                'customer_email' => $customer?->email ?? ($d['customer_email'] ?? null),
                'starts_at' => $plan[0]['start'], 'ends_at' => end($plan)['end'], 'status' => $status, 'source' => $source,
                'any_staff' => collect($items)->contains(fn ($i) => empty($i['staff_id'])),
                'notes' => $d['notes'] ?? null, 'deposit_cents' => $deposit, 'created_by' => $by?->id,
            ]);
            foreach ($plan as $p) {
                $a->items()->create([
                    'service_id' => $p['service']->id, 'variant_id' => $p['variant']?->id, 'staff_id' => $p['staff']->id, 'room_id' => $p['room']?->id,
                    'name' => $p['service']->name.($p['variant'] ? ' · '.$p['variant']->name : ''), 'starts_at' => $p['start'], 'ends_at' => $p['end'],
                    'duration_min' => $p['duration'], 'price_cents' => $p['price'],
                ]);
            }
            AuditLogger::log('appointment_created', $a, ['source' => $source], $by?->id);
            DB::afterCommit(function () use ($a, $status) {
                $fresh = $a->fresh(['items.staff', 'customer']);
                $status === 'pending' ? $this->notifier->bookingPending($fresh) : $this->notifyConfirmed($fresh);
                $this->notifier->staffNewBooking($fresh);
            });

            return $a->load('items');
        });
    }

    /** Desk bookings can place each service at its own time (e.g. couple's massage in two rooms). */
    private function manualPlan(array $items, array $times, bool $checkSchedule): ?array
    {
        $plan = [];
        foreach ($items as $i => $w) {
            $service = \App\Models\Service::where('active', true)->find($w['service_id']);
            $variant = ! empty($w['variant_id']) ? \App\Models\ServiceVariant::find($w['variant_id']) : null;
            $staff = ! empty($w['staff_id']) ? Staff::therapists()->find($w['staff_id']) : null;
            if (! $service || ! $staff || ! $this->availability->qualified($service)->contains('id', $staff->id)) {
                return null;
            }
            $start = Carbon::parse($times[$i]);
            $dur = $this->availability->duration($service, $variant);
            $end = $start->copy()->addMinutes($dur);
            if (! $this->availability->staffFree($staff, $start, $end, null, $checkSchedule)) {
                return null;
            }
            $room = $this->availability->needsRoom($service) ? $this->availability->pickRoom($service, $start, $end) : null;
            if ($this->availability->needsRoom($service) && ! $room) {
                return null;
            }
            $price = $variant ? (int) $variant->price_cents : (int) $service->price_cents;
            $plan[] = ['service' => $service, 'variant' => $variant, 'staff' => $staff, 'room' => $room, 'start' => $start, 'end' => $end, 'price' => $price, 'duration' => $dur];
        }

        return $plan;
    }

    /** Move a whole booking to a new start (and optionally hand the first service to another therapist). */
    public function move(Appointment $a, Carbon $newStart, ?int $staffId, Staff $by): Appointment
    {
        if (! $a->isActive() || in_array($a->status, ['checked_in', 'in_service'], true)) {
            throw new ApiException('This booking can no longer be moved.', 'APPT_STATE');
        }

        return DB::transaction(function () use ($a, $newStart, $staffId, $by) {
            $a = Appointment::with('items.service')->lockForUpdate()->findOrFail($a->id);
            Staff::therapists()->lockForUpdate()->get();
            $delta = (int) $a->starts_at->diffInMinutes($newStart, false);
            foreach ($a->items as $idx => $it) {
                $s = $it->starts_at->copy()->addMinutes($delta);
                $e = $it->ends_at->copy()->addMinutes($delta);
                $sid = ($idx === 0 && $staffId) ? $staffId : $it->staff_id;
                $staff = Staff::therapists()->find($sid);
                if (! $staff || ! $this->availability->qualified($it->service)->contains('id', $staff->id) || ! $this->availability->staffFree($staff, $s, $e, $a->id, false)) {
                    throw new ApiException('That time clashes with another booking or time off.', 'SLOT_TAKEN', 409);
                }
                $room = $it->room_id ? \App\Models\Room::find($it->room_id) : null;
                if ($this->availability->needsRoom($it->service) && (! $room || ! $this->availability->roomMatchesService($it->service, $room) || ! $this->availability->roomFree($room, $s, $e, $a->id))) {
                    throw new ApiException('The room is taken at that time.', 'ROOM_TAKEN', 409);
                }
            }
            foreach ($a->items as $idx => $it) {
                $it->update([
                    'starts_at' => $it->starts_at->copy()->addMinutes($delta), 'ends_at' => $it->ends_at->copy()->addMinutes($delta),
                    'staff_id' => ($idx === 0 && $staffId) ? $staffId : $it->staff_id,
                ]);
            }
            $a->update(['starts_at' => $a->starts_at->copy()->addMinutes($delta), 'ends_at' => $a->ends_at->copy()->addMinutes($delta), 'reminder_sent_at' => null]);
            AuditLogger::log('appointment_moved', $a, ['to' => $newStart->toDateTimeString()], $by->id);
            $fresh = $a->fresh(['items.staff', 'customer']);
            DB::afterCommit(fn () => $this->notifier->bookingRescheduled($fresh));

            return $fresh;
        });
    }

    public function setStatus(Appointment $a, string $status, Staff $by, ?string $reason = null): Appointment
    {
        $allowed = [
            'pending' => ['booked', 'confirmed', 'cancelled'],
            'booked' => ['confirmed', 'cancelled', 'no_show', 'checked_in'],
            'confirmed' => ['cancelled', 'no_show', 'checked_in'],
            'checked_in' => ['in_service', 'completed', 'cancelled'],
            'in_service' => ['completed'],
        ];
        if (! in_array($status, $allowed[$a->status] ?? [], true)) {
            throw new ApiException('A booking that is '.$a->status.' cannot become '.$status.'.', 'APPT_STATE');
        }
        $a->status = $status;
        if ($status === 'cancelled') {
            $a->cancelled_reason = $reason;
            $a->cancelled_at = now();
        }
        $a->save();
        AuditLogger::log('appointment_'.$status, $a, ['reason' => $reason], $by->id);
        if ($status === 'cancelled') {
            $this->notifier->bookingCancelled($a->load('items'));
        } elseif ($status === 'no_show') {
            $this->notifier->noShow($a->load('items'));
        }

        return $a;
    }

    /** Guest cancels from the link in their email, inside the cancellation window. */
    public function cancelByToken(string $token): Appointment
    {
        $a = Appointment::where('token', $token)->firstOrFail();
        if (! in_array($a->status, ['pending', 'booked', 'confirmed'], true)) {
            throw new ApiException('This booking cannot be cancelled online any more.', 'APPT_STATE');
        }
        $hours = (int) setting('booking_cancel_hours', 12);
        if ($a->starts_at->lt(now()->addHours($hours))) {
            throw new ApiException('Cancellations close '.$hours.' hours before the visit. Please call us.', 'TOO_LATE');
        }
        $a->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_reason' => 'Cancelled by guest']);
        AuditLogger::log('appointment_cancelled_by_guest', $a, [], null);
        $this->notifier->bookingCancelled($a->load('items'));

        return $a;
    }

    public function notifyConfirmed(Appointment $a): void
    {
        if (in_array($a->status, ['pending', 'cancelled'], true)) {
            return;
        }
        $this->notifier->bookingConfirmed($a);
    }

    /** Scheduler: reminders for tomorrow's guests. */
    public function sendReminders(): int
    {
        $hours = (int) setting('booking_reminder_hours', 24);
        if ($hours <= 0) {
            return 0;
        }
        $n = 0;
        Appointment::with('items')->whereIn('status', ['booked', 'confirmed'])->whereNull('reminder_sent_at')
            ->whereBetween('starts_at', [now(), now()->addHours($hours)])->each(function (Appointment $a) use (&$n) {
                $this->notifier->bookingReminder($a);
                $a->update(['reminder_sent_at' => now()]);
                $n++;
            });

        return $n;
    }

    /** Pending online bookings whose deposit never arrived are released after 30 minutes so the slot is free again. */
    public function releaseUnpaid(): int
    {
        $n = 0;
        Appointment::where('status', 'pending')->where('created_at', '<', now()->subMinutes(30))->each(function (Appointment $a) use (&$n) {
            $a->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_reason' => 'Deposit not paid in time']);
            $n++;
        });

        return $n;
    }
}
