<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageTemplate extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['wa_params' => 'array', 'channels' => 'array', 'is_marketing' => 'boolean', 'active' => 'boolean'];
    }
}
