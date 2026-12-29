<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffAdjustment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['date' => 'date', 'metadata' => 'array'];
    }

    public function shift()
    {
        return $this->belongsTo(TillShift::class, 'shift_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class)->withTrashed();
    }
}
