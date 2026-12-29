<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashMovement extends Model
{
    protected $guarded = [];

    public function shift()
    {
        return $this->belongsTo(TillShift::class, 'shift_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}
