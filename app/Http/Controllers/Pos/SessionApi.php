<?php

namespace App\Http\Controllers\Pos;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\TreatmentSession;
use App\Services\OrderPresenter;
use App\Services\OrderService;
use App\Services\SessionService;
use Illuminate\Http\Request;

/** Treatment timers, used by the till, the room board and a therapist's phone. Staff without till rights only touch their own treatments. */
class SessionApi extends Controller
{
    public function __construct(private SessionService $sessions, private OrderService $orders) {}

    private function own(Request $r, ?int $staffId): void
    {
        if (! $r->user()->hasPerm('pos.sell') && $staffId !== $r->user()->id) {
            throw new ApiException('That is not your treatment.', 'PERMISSION', 403);
        }
    }

    private function can(Request $r, string $perm): void
    {
        if (! $r->user()->hasPerm($perm)) {
            throw new ApiException('You may not do that.', 'PERMISSION', 403);
        }
    }

    private function out(?Order $o = null, ?TreatmentSession $s = null, array $extra = [])
    {
        return $this->ok(['session' => $s?->fresh(['staff', 'room.section', 'service', 'order.customer'])?->toLite(), 'order' => $o ? OrderPresenter::make($this->orders->fresh($o->id)) : null] + $extra);
    }

    public function live()
    {
        return $this->ok(['sessions' => $this->sessions->live(), 'board' => $this->sessions->roomBoard(), 'upcoming' => $this->upcoming()]);
    }

    public function rooms()
    {
        return $this->ok(['board' => $this->sessions->roomBoard()]);
    }

    /** Bookings about to start that are not running yet. */
    private function upcoming(): array
    {
        return \App\Models\AppointmentItem::with(['appointment', 'staff', 'room'])->where('starts_at', '>=', now()->subMinutes(30))->where('starts_at', '<', now()->addMinutes(120))
            ->whereHas('appointment', fn ($q) => $q->whereIn('status', ['pending', 'booked', 'confirmed', 'checked_in']))->orderBy('starts_at')->get()->map(fn ($i) => [
                'appointment_id' => $i->appointment_id, 'item_id' => $i->id, 'at' => $i->starts_at->format('H:i'), 'client' => $i->appointment?->customer_name, 'service' => $i->name, 'staff' => $i->staff?->name, 'room_id' => $i->room_id, 'room' => $i->room?->name,
                'status' => $i->appointment?->status, 'late' => $i->starts_at->lt(now()),
            ])->all();
    }

    /** Start the treatment on a ticket line. */
    public function start(Request $r, int $item)
    {
        $this->can($r, 'sessions.run');
        $line = OrderItem::findOrFail($item);
        $this->own($r, $line->staff_id);
        $s = $this->sessions->start($line, $r->user(), $r->integer('room_id') ?: null);

        return $this->out(Order::find($line->order_id), $s);
    }

    /** Start from a booking: check the guest in (opens the ticket) and start the first treatment. */
    public function startAppointment(Request $r, Appointment $appointment)
    {
        $this->can($r, 'sessions.run');
        $order = $this->orders->fromAppointment($appointment, $r->user());
        $line = OrderItem::where('order_id', $order->id)->where('type', 'service')->whereDoesntHave('session')->orderBy('id')->first();
        if (! $line) {
            throw new ApiException('Every treatment on this booking has already started.', 'SESSION_STATE');
        }
        $this->own($r, $line->staff_id);
        $s = $this->sessions->start($line, $r->user(), $r->integer('room_id') ?: null);

        return $this->out(Order::find($order->id), $s);
    }

    public function stop(Request $r, TreatmentSession $session)
    {
        $this->can($r, 'sessions.run');
        $this->own($r, $session->staff_id);
        $this->sessions->stop($session, $r->user());

        return $this->out(Order::find($session->order_id), $session);
    }

    public function extend(Request $r, TreatmentSession $session)
    {
        $this->can($r, 'sessions.extend');
        $this->own($r, $session->staff_id);
        $s = $this->sessions->extend($session, $r->integer('steps', 1), $r->user(), $r->boolean('force'));

        return $this->out(Order::find($session->order_id), $s);
    }

    /** "The client would like more time": anyone running the treatment may ask; the desk approves. */
    public function request(Request $r, TreatmentSession $session)
    {
        $this->can($r, 'sessions.run');
        $this->own($r, $session->staff_id);
        $s = $this->sessions->requestExtension($session, $r->integer('steps', 1), $r->user());

        return $this->out(null, $s);
    }

    public function approve(Request $r, TreatmentSession $session)
    {
        $this->can($r, 'sessions.approve');
        $steps = (int) ($session->extension_requested_steps ?: 1);
        $s = $this->sessions->extend($session, $steps, $r->user(), $r->boolean('force'));

        return $this->out(Order::find($session->order_id), $s);
    }

    public function dismiss(Request $r, TreatmentSession $session)
    {
        $this->can($r, 'sessions.approve');
        $this->sessions->dismissRequest($session);

        return $this->out(null, $session);
    }

    public function stopAll(Request $r, Order $order)
    {
        $this->can($r, 'sessions.run');
        $n = $this->sessions->stopAll($order, $r->user());

        return $this->out($order, null, ['stopped' => $n]);
    }
}
