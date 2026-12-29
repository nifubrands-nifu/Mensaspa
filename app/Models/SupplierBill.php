<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierBill extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['bill_date' => 'date', 'due_date' => 'date'];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function payments()
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function balanceCents(): int
    {
        return max(0, (int) $this->amount_cents - (int) $this->paid_cents);
    }

    public function isOverdue(): bool
    {
        return $this->balanceCents() > 0 && $this->due_date && $this->due_date->isPast();
    }
}
