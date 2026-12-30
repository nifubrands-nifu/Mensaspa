<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiftCardCheckoutSession extends Model
{
    protected $guarded = [];
    protected function casts(): array
    {
        return ['gift_card_code' => 'encrypted', 'amount_cents' => 'integer', 'expires_at' => 'datetime', 'authorized_at' => 'datetime', 'completed_at' => 'datetime'];
    }
    public function order() { return $this->belongsTo(Order::class); }
}
