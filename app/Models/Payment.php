<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['meta' => 'array', 'completed_at' => 'datetime'];
    }

    public function giftCard()
    {
        return $this->belongsTo(GiftCard::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function events()
    {
        return $this->hasMany(PaymentEvent::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function refundedCents(): int
    {
        return (int) $this->refunds->sum('amount_cents');
    }

    public function toLite(): array
    {
        return [
            'id' => $this->id, 'provider' => $this->provider, 'status' => $this->status, 'amount_cents' => (int) $this->amount_cents,
            'message' => $this->message, 'redirect_url' => $this->redirect_url, 'receipt' => $this->receipt,
            'tendered_cents' => $this->tendered_cents, 'change_cents' => (int) $this->change_cents, 'kind' => $this->kind,
        ];
    }
}
