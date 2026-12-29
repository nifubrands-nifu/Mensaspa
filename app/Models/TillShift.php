<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TillShift extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'closed_at' => 'datetime', 'summary' => 'array'];
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function closer()
    {
        return $this->belongsTo(Staff::class, 'closed_by');
    }

    public function movements()
    {
        return $this->hasMany(CashMovement::class, 'shift_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'shift_id');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
