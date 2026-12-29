<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    public const ACTIVE = ['pending', 'booked', 'confirmed', 'checked_in', 'in_service'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'cancelled_at' => 'datetime', 'reminder_sent_at' => 'datetime', 'any_staff' => 'boolean'];
    }

    public function items()
    {
        return $this->hasMany(AppointmentItem::class)->orderBy('starts_at');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function creator()
    {
        return $this->belongsTo(Staff::class, 'created_by');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeActive($q)
    {
        return $q->whereIn('status', self::ACTIVE);
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true);
    }

    public function totalCents(): int
    {
        return (int) $this->items->sum('price_cents');
    }

    public static function newRef(): string
    {
        do {
            $ref = 'BK'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        } while (static::where('ref', $ref)->exists());

        return $ref;
    }
}
