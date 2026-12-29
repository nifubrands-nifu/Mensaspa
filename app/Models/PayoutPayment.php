<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayoutPayment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['raw' => 'array', 'completed_at' => 'datetime'];
    }

    public function payout()
    {
        return $this->belongsTo(Payout::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class)->withTrashed();
    }
}
