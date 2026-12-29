<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTakeItem extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['expected_qty' => 'float', 'counted_qty' => 'float'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function variance(): ?float
    {
        return $this->counted_qty === null ? null : round($this->counted_qty - $this->expected_qty, 3);
    }
}
