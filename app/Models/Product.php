<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'track_stock' => 'boolean', 'tax_exempt' => 'boolean', 'active' => 'boolean',
            'stock_qty' => 'float', 'reorder_level' => 'float', 'reorder_qty' => 'float', 'pack_size' => 'float', 'commission_value' => 'float',
        ];
    }

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class)->latest('id');
    }

    public function isLow(): bool
    {
        return $this->track_stock && $this->reorder_level > 0 && $this->stock_qty <= $this->reorder_level;
    }

    public function scopeSellable($q)
    {
        return $q->where('active', true)->whereIn('kind', ['retail', 'both']);
    }
}
