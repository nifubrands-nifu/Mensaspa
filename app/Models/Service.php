<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tax_exempt' => 'boolean', 'is_addon' => 'boolean', 'online_bookable' => 'boolean', 'active' => 'boolean', 'is_timed' => 'boolean', 'allow_extension' => 'boolean',
            'commission_value' => 'float',
        ];
    }

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function variants()
    {
        return $this->hasMany(ServiceVariant::class)->where('active', true)->orderBy('duration_min');
    }

    public function staff()
    {
        return $this->belongsToMany(Staff::class, 'staff_services')->withPivot(['commission_type', 'commission_value', 'price_cents']);
    }

    public function consumables()
    {
        return $this->hasMany(ServiceConsumable::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}
