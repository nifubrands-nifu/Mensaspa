<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiftCardTransaction extends Model
{
    protected $guarded = [];
    public function giftCard() { return $this->belongsTo(GiftCard::class); }
}
