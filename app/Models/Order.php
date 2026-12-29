<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'closed_at' => 'datetime', 'service_charge_on' => 'boolean', 'discount_value' => 'float'];
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function cashier()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function assignee()
    {
        return $this->belongsTo(Staff::class, 'assignee_id');
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function shift()
    {
        return $this->belongsTo(TillShift::class, 'shift_id');
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function commissions()
    {
        return $this->hasMany(Commission::class);
    }

    public function etimsInvoices()
    {
        return $this->hasMany(EtimsInvoice::class);
    }

    public function sessions()
    {
        return $this->hasMany(TreatmentSession::class);
    }

    public function feedback()
    {
        return $this->hasOne(Feedback::class);
    }

    /** The link a client uses to rate this visit. Created the first time it is needed. */
    public function feedbackUrl(): string
    {
        if (! $this->feedback_token) {
            $this->forceFill(['feedback_token' => \Illuminate\Support\Str::random(28)])->save();
        }

        return url('/feedback/'.$this->feedback_token);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['open', 'held'], true);
    }

    /** What the guest has to pay in all: the bill and the tip. */
    public function payableCents(): int
    {
        return (int) $this->total_cents + (int) $this->tip_cents;
    }

    public function dueCents(): int
    {
        return max(0, $this->payableCents() - (int) $this->paid_cents);
    }
}
