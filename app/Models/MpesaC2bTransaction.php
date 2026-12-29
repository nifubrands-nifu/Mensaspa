<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MpesaC2bTransaction extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['raw' => 'array'];
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }
}
