<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EtimsInvoice extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['request' => 'array', 'response' => 'array', 'sent_at' => 'datetime'];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
