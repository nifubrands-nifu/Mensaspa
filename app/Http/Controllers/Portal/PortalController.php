<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\AppointmentItem;
use App\Models\AttendanceSession;
use App\Models\Commission;
use App\Models\Customer;
use App\Models\FeedbackItem;
use App\Models\Message;
use App\Models\OrderItem;
use App\Models\Payout;
use App\Models\Staff;
use App\Models\StaffTimeOff;
use App\Models\TreatmentSession;
use App\Services\AttendanceService;
use App\Services\AvailabilityService;
use App\Services\Comms\CommsService;
use App\Services\SessionService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** The staff phone: clock in, my bookings, my rota, my earnings, my clients, my messages, my ratings. Everything is "mine" unless the role says more. */
class PortalController extends Controller
{
    public function __construct(private AttendanceService $att, private AvailabilityService $av, private CommsService $comms) {}

    private function me(): Staff
    {
        return auth()->user();
    }

    /** Clients this person has looked after (a paid or open treatment, or a booking with them). */
    private function servedIds(): array
    {
        $me = $this->me();
        $a = AppointmentItem::where('staff_id', $me->id)->whereHas('appointment', fn ($q) => $q->whereNotNull('customer_id')->whereNotIn('status', ['cancelled']))->with('appointment')->get()->pluck('appointment.customer_id');
        $o = OrderItem::where('staff_id', $me->id)->whereHas('order', fn ($q) => $q->whereNotNull('customer_id'))->with('order')->get()->pluck('order.customer_id');

        return $a->merge($o)->filter()->unique()->values()->all();
    }

    private function need(string $perm): void
    {
        abort_unless($this->me()->hasPerm($perm), 403, 'You are not allowed to open this.');
    }

    public function home()
    {
        $me = $this->me();
        $open = $this->att->active($me);
        $mins = fn (Carbon $from) => $this->att->minutesBetween($me->id, $from, now());
        $today = AppointmentItem::with(['appointment.customer', 'room.section'])->where('staff_id', $me->id)->whereBetween('starts_at', [today(), today()->endOfDay()])->whereHas('appointment', fn ($q) => $q->whereNotIn('status', ['cancelled']))->orderBy('starts_at')->get();
        $running = TreatmentSession::with(['room', 'service', 'order.customer'])->where('staff_id', $me->id)->where('status', 'running')->first();

        return view('portal.home', [
            'open' => $open, 'hours' => ['today' => round($mins(today()) / 60, 1), 'week' => round($mins(now()->startOfWeek()) / 60, 1), 'month' => round($mins(now()->startOfMonth()) / 60, 1)],
            'scheduled' => collect($this->av->windows($me, now()))->sum(fn ($w) => $w[0]->diffInMinutes($w[1])) / 60, 'today' => $today, 'running' => $running,
            'earnedToday' => (int) Commission::where('staff_id', $me->id)->where('earned_at', '>=', today())->sum('amount_cents'),
        ]);
    }

    public function schedule(Request $request)
    {
        $this->need('appointments.view');
        $me = $this->me();
        $tab = $request->input('tab', 'upcoming');
        $q = AppointmentItem::with(['appointment.customer', 'room.section'])->where('staff_id', $me->id)->whereHas('appointment', fn ($w) => $w->whereNotIn('status', $tab === 'past' ? ['pending'] : ['cancelled', 'no_show', 'completed']));
        $items = $tab === 'past'
            ? $q->where('starts_at', '<', now())->where('starts_at', '>=', now()->subDays(45))->orderByDesc('starts_at')->limit(120)->get()
            : $q->where('ends_at', '>=', now())->where('starts_at', '<=', now()->addDays(14))->orderBy('starts_at')->get();
        $earned = Commission::where('staff_id', $me->id)->whereIn('order_item_id', OrderItem::whereIn('appointment_item_id', $items->pluck('id'))->pluck('id'))->get()->groupBy('order_item_id');
        $lines = OrderItem::whereIn('appointment_item_id', $items->pluck('id'))->get()->keyBy('appointment_item_id');

        return view('portal.schedule', ['items' => $items->groupBy(fn ($i) => $i->starts_at->format('Y-m-d')), 'tab' => $tab, 'earned' => $earned, 'lines' => $lines, 'canRun' => $me->hasPerm('sessions.run')]);
    }

    public function rota(Request $request)
    {
        $me = $this->me();
        $start = $request->filled('week') ? Carbon::parse($request->input('week'))->startOfWeek() : now()->startOfWeek();
        $days = collect(range(0, 6))->map(fn ($i) => $start->copy()->addDays($i));
        $mine = $days->map(function ($d) use ($me) {
            $off = StaffTimeOff::where('staff_id', $me->id)->where('starts_at', '<=', $d->copy()->endOfDay())->where('ends_at', '>=', $d->copy()->startOfDay())->first();
            $att = AttendanceSession::where('staff_id', $me->id)->whereDate('clock_in_at', $d)->get();

            return ['date' => $d, 'windows' => $this->av->windows($me, $d->copy()), 'off' => $off, 'worked' => round($att->sum(fn ($a) => $a->minutes()) / 60, 1), 'late' => (int) $att->sum('late_minutes'), 'bookings' => AppointmentItem::where('staff_id', $me->id)->whereDate('starts_at', $d)->whereHas('appointment', fn ($q) => $q->whereNotIn('status', ['cancelled']))->count()];
        });
        $team = $me->hasPerm('rota.team') ? Staff::where('active', true)->where('is_therapist', true)->where('id', '!=', $me->id)->orderBy('name')->get()->map(fn ($s) => ['staff' => $s, 'days' => $days->map(fn ($d) => collect($this->av->windows($s, $d->copy()))->map(fn ($w) => $w[0]->format('H:i').'-'.$w[1]->format('H:i'))->implode(', '))]) : collect();

        return view('portal.rota', ['start' => $start, 'days' => $mine, 'team' => $team, 'weekHours' => round($mine->sum('worked'), 1)]);
    }

    public function earnings(Request $request)
    {
        $this->need('my.earnings');
        $me = $this->me();
        $from = $request->filled('from') ? Carbon::parse($request->input('from'))->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->input('to'))->endOfDay() : now()->endOfDay();
        $rows = Commission::with('order', 'item')->where('staff_id', $me->id)->whereBetween('earned_at', [$from, $to])->latest('earned_at')->get();

        return view('portal.earnings', [
            'rows' => $rows->take(80), 'from' => $from, 'to' => $to, 'byDay' => $rows->groupBy(fn ($c) => $c->earned_at->format('Y-m-d'))->map(fn ($g) => (int) $g->sum('amount_cents'))->sortKeysDesc(),
            'kinds' => $rows->groupBy('kind')->map(fn ($g) => (int) $g->sum('amount_cents')), 'total' => (int) $rows->sum('amount_cents'), 'unpaid' => (int) Commission::where('staff_id', $me->id)->where('status', 'pending')->sum('amount_cents'),
            'treatments' => (int) OrderItem::where('staff_id', $me->id)->where('type', 'service')->whereHas('order', fn ($q) => $q->where('status', 'paid')->whereBetween('closed_at', [$from, $to]))->sum('qty'),
            'hours' => round($this->att->minutesBetween($me->id, $from, $to) / 60, 1), 'payouts' => Payout::where('staff_id', $me->id)->whereIn('status', ['approved', 'paid'])->latest('id')->limit(8)->get(),
        ]);
    }

    public function clients(Request $request)
    {
        $this->need('clients.served');
        $ids = $this->servedIds();
        $q = Customer::whereIn('id', $ids)->with('tier');
        if ($t = trim((string) $request->input('q', ''))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('phone', 'like', "%$t%"));
        }
        $visits = OrderItem::where('staff_id', $this->me()->id)->where('type', 'service')->whereHas('order', fn ($o) => $o->where('status', 'paid'))->with('order')->get()->groupBy('order.customer_id')->map(fn ($g) => ['n' => $g->pluck('order_id')->unique()->count(), 'last' => $g->max(fn ($i) => $i->order->closed_at)]);

        return view('portal.clients', ['clients' => $q->orderBy('name')->limit(150)->get(), 'visits' => $visits, 'term' => $t]);
    }

    public function client(Customer $customer)
    {
        $this->need('clients.served');
        abort_unless(in_array($customer->id, $this->servedIds(), true), 403, 'You have not served this client.');
        $me = $this->me();
        $hist = OrderItem::with('order')->where('staff_id', $me->id)->where('type', 'service')->whereHas('order', fn ($o) => $o->where('customer_id', $customer->id)->where('status', 'paid'))->latest('id')->limit(15)->get();
        $next = AppointmentItem::with('appointment')->where('staff_id', $me->id)->where('starts_at', '>=', now())->whereHas('appointment', fn ($q) => $q->where('customer_id', $customer->id)->whereNotIn('status', ['cancelled']))->orderBy('starts_at')->limit(3)->get();

        return view('portal.client', ['c' => $customer, 'hist' => $hist, 'next' => $next, 'canMsg' => $this->canMessage($customer), 'contact' => $this->comms->contact($customer->phone)]);
    }

    public function addNote(Request $request, Customer $customer)
    {
        $this->need('clients.served');
        abort_unless(in_array($customer->id, $this->servedIds(), true), 403);
        $d = $request->validate(['note' => 'required|string|max:500']);
        $line = '['.now()->format('d M Y').' '.$this->me()->name.'] '.trim($d['note']);
        $customer->update(['notes' => trim(($customer->notes ? $customer->notes."\n" : '').$line)]);

        return back()->with('status', 'Note added to the client.');
    }

    private function canMessage(Customer $c): bool
    {
        $me = $this->me();

        return $me->hasPerm('comms.send') || ($me->hasPerm('comms.send_served') && in_array($c->id, $this->servedIds(), true));
    }

    public function messages()
    {
        $me = $this->me();
        abort_unless($me->hasPerm('comms.send_served') || $me->hasPerm('comms.send'), 403);
        $served = Customer::whereIn('id', $this->servedIds())->whereNotNull('phone')->get();
        $contacts = $served->mapWithKeys(fn ($c) => [$this->comms->contact($c->phone) => $c])->filter(fn ($c, $k) => $k);
        $latest = Message::whereIn('contact', $contacts->keys())->selectRaw('max(id) id')->groupBy('contact')->pluck('id');
        $threads = Message::whereIn('id', $latest)->orderByDesc('id')->get();
        $unread = Message::where('direction', 'in')->whereNull('read_at')->whereIn('contact', $contacts->keys())->selectRaw('contact, count(*) c')->groupBy('contact')->pluck('c', 'contact');

        return view('portal.messages', ['threads' => $threads, 'contacts' => $contacts, 'unread' => $unread]);
    }

    public function thread(string $contact)
    {
        $c = Customer::where('phone', 'like', '%'.substr($contact, -9))->first();
        abort_unless($c && $this->canMessage($c), 403, 'You can only message clients you have served.');
        Message::where('contact', $contact)->where('direction', 'in')->whereNull('read_at')->update(['read_at' => now()]);

        return view('portal.thread', ['c' => $c, 'contact' => $contact, 'msgs' => Message::where('contact', $contact)->orderBy('id')->limit(200)->get(), 'window' => $this->comms->windowOpen($c), 'waOn' => $this->comms->waOn(), 'smsOn' => $this->comms->smsOn()]);
    }

    public function send(Request $request, string $contact)
    {
        $c = Customer::where('phone', 'like', '%'.substr($contact, -9))->first();
        abort_unless($c && $this->canMessage($c), 403);
        $d = $request->validate(['body' => 'required|string|max:1000', 'channel' => 'required|in:sms,whatsapp']);
        if ($c->sms_opt_out && $d['channel'] === 'sms') {
            return back()->withErrors(['body' => 'This client has asked us to stop SMS.']);
        }
        try {
            $this->comms->reply($contact, $d['body'], $d['channel'], $this->me());
        } catch (ApiException $e) {
            return back()->withErrors(['body' => $e->getMessage()])->withInput();
        }

        return back()->with('status', 'Sent. It is also in the central message log.');
    }

    public function feedback()
    {
        $this->need('feedback.own');
        $me = $this->me();
        $items = FeedbackItem::with('feedback')->where('kind', 'staff')->where('staff_id', $me->id)->latest('id')->limit(60)->get();
        $dist = collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($r) => [$r => $items->where('rating', $r)->count()]);

        return view('portal.feedback', ['items' => $items, 'avg' => $items->count() ? round($items->avg('rating'), 2) : null, 'dist' => $dist]);
    }

    public function leaderboard()
    {
        $this->need('leaderboard.view');

        return view('portal.leaderboard');
    }

    public function more()
    {
        return view('portal.more');
    }

    // ---- JSON for the buttons ---------------------------------------------------------------------------------
    public function clock(Request $request)
    {
        $me = $this->me();
        $dev = $request->attributes->get('device');
        match ($request->input('action')) {
            'in' => $this->att->clockIn($me, 'phone', $dev?->id),
            'out' => $this->att->clockOut($me),
            'break' => $this->att->startBreak($me),
            'resume' => $this->att->endBreak($me),
            default => throw new ApiException('Unknown action.', 'ACTION'),
        };
        $a = $this->att->active($me);

        return $this->ok(['clocked_in' => (bool) $a, 'since' => $a?->clock_in_at?->format('H:i'), 'on_break' => (bool) $a?->break_started_at, 'late_minutes' => (int) $a?->late_minutes, 'worked' => $a ? round($a->minutes() / 60, 1) : 0]);
    }
}
