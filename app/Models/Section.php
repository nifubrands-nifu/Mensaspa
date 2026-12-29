<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function rooms()
    {
        return $this->hasMany(Room::class)->orderBy('sort')->orderBy('name');
    }

    public function services()
    {
        return $this->hasMany(Service::class);
    }
}
