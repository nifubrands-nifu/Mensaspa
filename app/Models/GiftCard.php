<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiftCard extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['initial_value_cents' => 'integer', 'balance_cents' => 'integer', 'paid_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function buyer() { return $this->belongsTo(Customer::class, 'buyer_customer_id'); }
    public function recipient() { return $this->belongsTo(Customer::class, 'recipient_customer_id'); }
    public function transactions() { return $this->hasMany(GiftCardTransaction::class); }
    public function paymentAttempts() { return $this->hasMany(Payment::class); }
}
