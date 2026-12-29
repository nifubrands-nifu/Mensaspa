<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Integration extends Model
{
    protected $guarded = [];

    protected $hidden = ['config'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'last_test_ok' => 'boolean', 'last_test_at' => 'datetime'];
    }

    public function settings(): array
    {
        if (! $this->config) {
            return [];
        }
        try {
            return json_decode(Crypt::decryptString($this->config), true) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    public function saveSettings(array $s): void
    {
        $this->config = Crypt::encryptString(json_encode($s));
    }
}
