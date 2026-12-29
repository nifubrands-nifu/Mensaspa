<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItemUsage extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['standard_qty' => 'float', 'actual_qty' => 'float', 'extra' => 'boolean', 'posted_at' => 'datetime'];
    }

    public function item()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class)->withTrashed();
    }
}
