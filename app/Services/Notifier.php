<?php

namespace App\Services;

use App\Mail\BookingMail;
use App\Models\Appointment;
use App\Models\Staff;
use App\Services\Comms\CommsService;
use Illuminate\Support\Facades\Mail;

/**
 * Booking messages. Email goes out here; WhatsApp and SMS go through the Communications hub, which picks the channel,
 * respects opt-outs and falls back from WhatsApp to SMS. A message that fails never undoes a booking.
 */
class Notifier
{
    public function __construct(private CommsService $comms) {}

    public function vars(Appointment $a): array
    {
        $a->loadMissing('items.staff', 'customer');
        $staff = $a->items->pluck('staff.name')->filter()->unique()->implode(' & ');

        return [
            'first_name' => explode(' ', trim($a->customer_name))[0], 'name' => $a->customer_name, 'ref' => $a->ref, 'date' => $a->starts_at->format('D j M'), 'time' => $a->starts_at->format('H:i'),
            'services' => $a->items->pluck('name')->implode(', '), 'staff' => $staff ?: 'our team', 'link' => url('/book/'.$a->ref.'?t='.$a->token),
            'deposit' => money((int) $a->deposit_cents), 'total' => money($a->totalCents()),
        ];
    }

    private function toClient(Appointment $a, string $event, array $extra = []): void
    {
        try {
            $this->comms->toCustomer($event, $a->customer, $this->vars($a) + $extra, ['appointment_id' => $a->id], $a->customer_phone);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function email(Appointment $a, string $kind, string $subject): void
    {
        try {
            if (setting('booking_notify_email') && $a->customer_email) {
                Mail::to($a->customer_email)->send(new BookingMail($a, $kind, $subject));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function bookingConfirmed(Appointment $a): void
    {
        $this->email($a, 'confirmed', 'Your booking '.$a->ref.' is confirmed');
        $this->toClient($a, 'booking_confirmed');
    }

    public function bookingPending(Appointment $a): void
    {
        $this->toClient($a, 'booking_pending');
    }

    public function depositReceived(Appointment $a, int $amountCents): void
    {
        $this->toClient($a, 'deposit_received', ['amount' => money($amountCents)]);
    }

    public function bookingReminder(Appointment $a): void
    {
        $this->email($a, 'reminder', 'Reminder: your visit '.$a->starts_at->format('D j M, H:i'));
        $this->toClient($a, 'booking_reminder');
    }

    public function bookingRescheduled(Appointment $a): void
    {
        $this->toClient($a, 'booking_rescheduled');
        $this->staff($a, 'staff_booking_changed', 'was moved');
    }

    public function bookingCancelled(Appointment $a): void
    {
        $this->email($a, 'cancelled', 'Your booking '.$a->ref.' was cancelled');
        $this->toClient($a, 'booking_cancelled');
        $this->staff($a, 'staff_booking_changed', 'was cancelled');
    }

    public function noShow(Appointment $a): void
    {
        $this->toClient($a, 'no_show');
    }

    public function staffNewBooking(Appointment $a): void
    {
        $this->staff($a, 'staff_new_booking', '');
    }

    /** Each therapist on the booking hears about it once. */
    private function staff(Appointment $a, string $event, string $change): void
    {
        if (! setting('comms_notify_staff_booking')) {
            return;
        }
        try {
            $a->loadMissing('items.staff');
            foreach ($a->items->pluck('staff')->filter()->unique('id') as $s) {
                /** @var Staff $s */
                $mine = $a->items->where('staff_id', $s->id)->first();
                $this->comms->toPhone($event, 'staff', $s->phone, [
                    'staff_name' => $s->name, 'client' => $a->customer_name, 'date' => $mine->starts_at->format('D j M'), 'time' => $mine->starts_at->format('H:i'),
                    'services' => $a->items->where('staff_id', $s->id)->pluck('name')->implode(', '), 'ref' => $a->ref, 'change' => $change,
                ], $s, ['appointment_id' => $a->id]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
