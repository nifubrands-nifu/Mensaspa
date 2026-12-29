<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffAdjustment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class)->withTrashed();
    }
}
