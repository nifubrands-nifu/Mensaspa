<?php

namespace App\Http\Controllers\Pos;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Room;
use App\Models\Staff;
use App\Payments\PaymentManager;
use App\Services\AppointmentService;
use App\Services\AvailabilityService;
use App\Services\PaymentService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AppointmentApi extends Controller
{
    public function __construct(private AppointmentService $svc, private AvailabilityService $availability) {}

    private function shape(Appointment $a): array
    {
        $a->loadMissing('items.staff', 'items.room', 'customer');

        return [
            'id' => $a->id, 'ref' => $a->ref, 'status' => $a->status, 'source' => $a->source, 'customer_id' => $a->customer_id,
            'customer_name' => $a->customer_name, 'customer_phone' => $a->customer_phone, 'customer_email' => $a->customer_email,
            'starts_at' => $a->starts_at->format('Y-m-d H:i'), 'ends_at' => $a->ends_at->format('Y-m-d H:i'), 'notes' => $a->notes,
            'deposit_cents' => (int) $a->deposit_cents, 'deposit_paid_cents' => (int) $a->deposit_paid_cents, 'order_id' => $a->order_id,
            'total_cents' => $a->totalCents(), 'client_notes' => $a->customer?->notes, 'any_staff' => (bool) $a->any_staff,
            'items' => $a->items->map(fn ($i) => [
                'id' => $i->id, 'name' => $i->name, 'staff_id' => $i->staff_id, 'staff_name' => $i->staff?->name, 'staff_color' => $i->staff?->color,
                'room' => $i->room?->name, 'starts_at' => $i->starts_at->format('Y-m-d H:i'), 'ends_at' => $i->ends_at->format('Y-m-d H:i'),
                'duration_min' => (int) $i->duration_min, 'price_cents' => (int) $i->price_cents,
            ])->values(),
        ];
    }

    /** One day in the book: therapists as columns, bookings as blocks, plus the working hours so the grid can grey out the rest. */
    public function day(Request $r)
    {
        $day = Carbon::parse($r->input('date', today()->toDateString()))->startOfDay();
        $appts = Appointment::with('items.staff', 'items.room', 'customer')->whereBetween('starts_at', [$day, $day->copy()->endOfDay()])->whereNotIn('status', ['cancelled'])->orderBy('starts_at')->get();
        $staff = Staff::therapists()->orderBy('name')->get()->map(fn ($s) => [
            'id' => $s->id, 'name' => $s->name, 'color' => $s->color,
            'windows' => collect($this->availability->windows($s, $day->copy()))->map(fn ($w) => [$w[0]->format('H:i'), $w[1]->format('H:i')])->values(),
            'off' => \App\Models\StaffTimeOff::where('staff_id', $s->id)->where('starts_at', '<', $day->copy()->endOfDay())->where('ends_at', '>', $day)->get()->map(fn ($t) => [max($t->starts_at, $day)->format('H:i'), min($t->ends_at, $day->copy()->endOfDay())->format('H:i'), $t->type])->values(),
        ]);

        return $this->ok([
            'date' => $day->toDateString(), 'open' => (string) setting('booking_open_time', '09:00'), 'close' => (string) setting('booking_close_time', '20:00'),
            'staff' => $staff, 'appointments' => $appts->map(fn ($a) => $this->shape($a)),
            'rooms' => Room::where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Appointment $appointment)
    {
        return $this->ok(['appointment' => $this->shape($appointment)]);
    }

    /** Free start times for the chosen services on a day. Used by the desk and by the guest booking page. */
    public function slots(Request $r)
    {
        $d = $r->validate(['date' => 'required|date', 'items' => 'required|array|min:1', 'items.*.service_id' => 'required|integer', 'items.*.variant_id' => 'nullable|integer', 'items.*.staff_id' => 'nullable|integer']);

        return $this->ok(['slots' => $this->availability->slots($d['items'], Carbon::parse($d['date']), false)]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'customer_id' => 'nullable|integer', 'customer_name' => 'required_without:customer_id|nullable|string|max:120', 'customer_phone' => 'nullable|string|max:30', 'customer_email' => 'nullable|email',
            'starts_at' => 'required|date', 'items' => 'required|array|min:1', 'items.*.service_id' => 'required|integer', 'items.*.variant_id' => 'nullable|integer',
            'items.*.staff_id' => 'nullable|integer', 'notes' => 'nullable|string|max:1000', 'deposit' => 'nullable|numeric|min:0', 'override_hours' => 'nullable|boolean',
        ]);
        $source = in_array($r->input('source'), ['phone', 'walk_in'], true) ? $r->input('source') : 'pos';
        $a = $this->svc->create($d + ['deposit_cents' => Money::toCents($d['deposit'] ?? 0)], $r->user(), $source, ! $r->boolean('override_hours'));

        return $this->ok(['appointment' => $this->shape($a)], 201);
    }

    public function move(Request $r, Appointment $appointment)
    {
        $d = $r->validate(['starts_at' => 'required|date', 'staff_id' => 'nullable|integer']);
        $a = $this->svc->move($appointment, Carbon::parse($d['starts_at']), $d['staff_id'] ?? null, $r->user());

        return $this->ok(['appointment' => $this->shape($a)]);
    }

    public function status(Request $r, Appointment $appointment)
    {
        $d = $r->validate(['status' => 'required|in:confirmed,cancelled,no_show,in_service,completed', 'reason' => 'nullable|string|max:200']);
        if ($d['status'] === 'cancelled' && empty($d['reason'])) {
            throw new ApiException('Add a reason for cancelling.', 'REASON');
        }
        $a = $this->svc->setStatus($appointment, $d['status'], $r->user(), $d['reason'] ?? null);

        return $this->ok(['appointment' => $this->shape($a)]);
    }

    /** Take (part of) the booking deposit now, by M-Pesa, Airtel or card link. */
    public function deposit(Request $r, Appointment $appointment, PaymentService $payments)
    {
        $d = $r->validate(['provider' => 'required|string', 'amount' => 'nullable|numeric|min:0', 'phone' => 'nullable|string|max:30', 'email' => 'nullable|email']);
        $p = $payments->startDeposit($appointment, $d['provider'], Money::toCents($d['amount'] ?? 0), array_filter(['phone' => $d['phone'] ?? null, 'email' => $d['email'] ?? null]), $r->user());

        return $this->ok(['payment' => $p->toLite(), 'methods' => app(PaymentManager::class)->depositMethods()]);
    }
}
