<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    protected $guarded = [];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['paired_at' => 'datetime', 'last_seen_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class)->withTrashed();
    }

    public function pairer()
    {
        return $this->belongsTo(Staff::class, 'paired_by');
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null;
    }

    public function kindLabel(): string
    {
        return ['till' => 'Till / front desk', 'staff' => 'Staff phone', 'full' => 'Manager (full access)', 'display' => 'Wall screen'][$this->kind] ?? $this->kind;
    }

    /** "Chrome on Android" from the browser string, for the device list. */
    public function browser(): string
    {
        $ua = (string) $this->user_agent;
        $os = str_contains($ua, 'Android') ? 'Android' : (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') ? 'iOS' : (str_contains($ua, 'Windows') ? 'Windows' : (str_contains($ua, 'Mac') ? 'Mac' : (str_contains($ua, 'Linux') ? 'Linux' : '?'))));
        $b = str_contains($ua, 'Edg') ? 'Edge' : (str_contains($ua, 'Chrome') ? 'Chrome' : (str_contains($ua, 'Firefox') ? 'Firefox' : (str_contains($ua, 'Safari') ? 'Safari' : 'Browser')));

        return $b.' on '.$os;
    }
}
