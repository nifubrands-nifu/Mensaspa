<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payout extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'paid_at' => 'datetime', 'approved_at' => 'datetime', 'statutory_applied' => 'boolean', 'hours_worked' => 'float'];
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class)->withTrashed();
    }

    public function payments()
    {
        return $this->hasMany(PayoutPayment::class)->latest('id');
    }

    public function commissions()
    {
        return $this->hasMany(Commission::class);
    }

    public function adjustments()
    {
        return $this->hasMany(StaffAdjustment::class);
    }
}
