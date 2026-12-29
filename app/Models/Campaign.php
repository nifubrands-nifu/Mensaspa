<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['segment' => 'array', 'wa_params' => 'array', 'scheduled_at' => 'datetime'];
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }
}
