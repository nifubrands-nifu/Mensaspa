<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffTimeOff extends Model
{
    protected $table = 'staff_time_off';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}
