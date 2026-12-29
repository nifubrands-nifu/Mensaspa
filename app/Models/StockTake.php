<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTake extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['posted_at' => 'datetime'];
    }

    public function items()
    {
        return $this->hasMany(StockTakeItem::class);
    }

    public function starter()
    {
        return $this->belongsTo(Staff::class, 'started_by');
    }
}
