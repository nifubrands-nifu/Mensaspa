<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoodsReceiptItem extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['qty' => 'float'];
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
