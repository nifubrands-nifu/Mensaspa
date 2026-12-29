<?php

namespace App\Http\Controllers\Front;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Payments\PaymentManager;
use App\Services\AppointmentService;
use App\Services\AvailabilityService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Public JSON for the online booking page. No sign-in; every write is rate limited and tied to a booking token. */
class BookingApiController extends Controller
{
    public function __construct(private AvailabilityService $availability, private AppointmentService $svc) {}

    private function guard(): void
    {
        if (! setting('booking_online_enabled')) {
            throw new ApiException('Online booking is switched off. Please call us.', 'BOOKING_OFF', 403);
        }
    }

    public function services()
    {
        $this->guard();
        $cats = ServiceCategory::where('active', true)->where('kind', 'service')->orderBy('sort')->orderBy('name')->get();
        $services = Service::with('variants')->where('active', true)->where('online_bookable', true)->orderBy('sort')->orderBy('name')->get()->groupBy('category_id');

        return $this->ok([
            'business' => ['name' => setting('business_name'), 'phone' => setting('business_phone'), 'currency' => setting('currency_symbol')],
            'rules' => ['max_days' => (int) setting('booking_max_days_ahead'), 'lead_hours' => (int) setting('booking_lead_hours'), 'any_staff' => (bool) setting('booking_allow_any_staff'), 'cancel_hours' => (int) setting('booking_cancel_hours'), 'deposit_percent' => (float) setting('booking_deposit_percent'), 'deposit_required' => (bool) setting('booking_deposit_required'), 'terms_enabled' => (bool) setting('booking_terms_enabled'), 'terms' => (string) setting('booking_terms', '')],
            'categories' => $cats->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->name, 'color' => $c->color,
                'services' => ($services[$c->id] ?? collect())->map(fn ($s) => [
                    'id' => $s->id, 'name' => $s->name, 'description' => $s->description, 'duration_min' => (int) $s->duration_min, 'price_cents' => (int) $s->price_cents, 'addon' => (bool) $s->is_addon,
                    'variants' => $s->variants->map(fn ($v) => ['id' => $v->id, 'name' => $v->name, 'duration_min' => (int) $v->duration_min, 'price_cents' => (int) $v->price_cents])->values(),
                ])->values(),
            ])->filter(fn ($c) => $c['services']->isNotEmpty())->values(),
        ]);
    }

    /** Therapists who can do every chosen service (online-bookable only). */
    public function staff(Request $r)
    {
        $this->guard();
        $ids = array_filter(array_map('intval', explode(',', (string) $r->input('services', ''))));
        $sets = [];
        foreach (Service::whereIn('id', $ids)->get() as $s) {
            $sets[] = $this->availability->qualified($s, true)->keyBy('id');
        }
        $common = collect($sets)->reduce(fn ($carry, $set) => $carry === null ? $set : $carry->intersectByKeys($set));

        return $this->ok(['any' => (bool) setting('booking_allow_any_staff'), 'staff' => ($common ?? collect())->values()->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'title' => $s->job_title, 'bio' => $s->bio, 'color' => $s->color])]);
    }

    public function slots(Request $r)
    {
        $this->guard();
        $items = json_decode((string) $r->input('items', '[]'), true);
        if (! is_array($items) || ! $items) {
            throw new ApiException('Choose a service.', 'NO_SERVICE');
        }
        $items = collect($items)->map(fn ($i) => ['service_id' => (int) ($i['service_id'] ?? 0), 'variant_id' => ! empty($i['variant_id']) ? (int) $i['variant_id'] : null, 'staff_id' => ! empty($i['staff_id']) ? (int) $i['staff_id'] : null])->all();
        $day = Carbon::parse((string) $r->input('date', today()->toDateString()));
        if ($day->lt(today()) || $day->gt(today()->addDays((int) setting('booking_max_days_ahead', 60)))) {
            return $this->ok(['slots' => []]);
        }

        return $this->ok(['slots' => collect($this->availability->slots($items, $day, true))->map(fn ($s) => ['time' => $s['time']])->all()]);
    }

    public function store(Request $r)
    {
        $this->guard();
        $d = $r->validate([
            'name' => 'required|string|max:120', 'phone' => 'required|string|min:7|max:30', 'email' => 'nullable|email|max:120', 'starts_at' => 'required|date',
            'items' => 'required|array|min:1|max:5', 'items.*.service_id' => 'required|integer', 'items.*.variant_id' => 'nullable|integer', 'items.*.staff_id' => 'nullable|integer',
            'notes' => 'nullable|string|max:500', 'terms_accepted' => ((bool) setting('booking_terms_enabled') && trim((string) setting('booking_terms', '')) !== '') ? 'accepted' : 'nullable|boolean', 'marketing_opt_in' => 'nullable|boolean', 'whatsapp_opt_in' => 'nullable|boolean',
        ]);
        $a = $this->svc->create([
            'customer_name' => $d['name'], 'customer_phone' => $d['phone'], 'customer_email' => $d['email'] ?? null, 'starts_at' => $d['starts_at'],
            'items' => $d['items'], 'notes' => $d['notes'] ?? null, 'marketing_opt_in' => $d['marketing_opt_in'] ?? false, 'whatsapp_opt_in' => $d['whatsapp_opt_in'] ?? false,
        ], null, 'online');

        return $this->ok([
            'ref' => $a->ref, 'token' => $a->token, 'status' => $a->status, 'starts_at' => $a->starts_at->format('D j M Y, H:i'), 'deposit_cents' => (int) $a->deposit_cents,
            'total_cents' => $a->totalCents(), 'methods' => $a->deposit_cents > 0 ? app(PaymentManager::class)->depositMethods() : [], 'manage_url' => url('/book/'.$a->ref.'?t='.$a->token),
        ], 201);
    }

    private function find(string $ref, ?string $token): Appointment
    {
        $a = Appointment::where('ref', $ref)->firstOrFail();
        if (! $token || ! hash_equals($a->token, $token)) {
            throw new ApiException('Not found.', 'NOT_FOUND', 404);
        }

        return $a;
    }

    public function deposit(Request $r, string $ref, PaymentService $payments)
    {
        $this->guard();
        $a = $this->find($ref, (string) $r->input('token'));
        if ($a->status !== 'pending') {
            throw new ApiException('This booking does not need a deposit.', 'APPT_STATE');
        }
        $d = $r->validate(['provider' => 'required|string', 'phone' => 'nullable|string|max:30', 'email' => 'nullable|email']);
        $p = $payments->startDeposit($a, $d['provider'], 0, array_filter(['phone' => $d['phone'] ?? $a->customer_phone, 'email' => $d['email'] ?? $a->customer_email]));

        return $this->ok(['payment' => $p->toLite()]);
    }

    /** Polled by the confirmation page while the deposit is pending. */
    public function status(Request $r, string $ref, PaymentService $payments)
    {
        $a = $this->find($ref, (string) $r->input('token'));
        $p = Payment::where('appointment_id', $a->id)->where('kind', 'deposit')->latest('id')->first();
        if ($p && $p->isPending()) {
            $p = $payments->check($p);
            $a->refresh();
        }

        return $this->ok(['status' => $a->status, 'deposit_paid_cents' => (int) $a->deposit_paid_cents, 'payment' => $p?->toLite()]);
    }
}
