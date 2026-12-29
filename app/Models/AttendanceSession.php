<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSession extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['clock_in_at' => 'datetime', 'clock_out_at' => 'datetime', 'break_started_at' => 'datetime', 'scheduled_start' => 'datetime'];
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function minutes(): int
    {
        $end = $this->clock_out_at ?? now();
        $break = (int) $this->break_minutes + ($this->break_started_at && ! $this->clock_out_at ? (int) $this->break_started_at->diffInMinutes(now()) : 0);

        return max(0, (int) $this->clock_in_at->diffInMinutes($end) - $break);
    }

    public function scopeOpen($q)
    {
        return $q->whereNull('clock_out_at');
    }
}
