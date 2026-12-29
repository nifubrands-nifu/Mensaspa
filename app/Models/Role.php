<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** A named set of permissions. Rows are editable in Admin > Access; config/spa.php only seeds the first ones. */
class Role extends Model
{
    protected $guarded = [];

    private static ?array $cache = null;

    protected function casts(): array
    {
        return ['perms' => 'array', 'needs_clock_in' => 'boolean', 'backoffice' => 'boolean', 'is_system' => 'boolean', 'max_discount_percent' => 'float'];
    }

    /** All roles by slug, loaded once per request. Falls back to config before the table exists. */
    public static function map(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $out = [];
        try {
            if (Schema::hasTable('roles')) {
                foreach (self::query()->get() as $r) {
                    $out[$r->slug] = $r;
                }
            }
        } catch (\Throwable) {
        }
        if (! $out) {
            foreach (config('spa.roles', []) as $slug => $def) {
                $out[$slug] = new self(['slug' => $slug, 'name' => $def['label'], 'perms' => $def['perms'], 'needs_clock_in' => ! in_array($slug, ['owner', 'manager']), 'backoffice' => in_array($slug, ['owner', 'manager']), 'is_system' => $slug === 'owner']);
            }
        }

        return self::$cache = $out;
    }

    public static function forget(): void
    {
        self::$cache = null;
    }

    public static function find_(string $slug): ?self
    {
        return self::map()[$slug] ?? null;
    }

    public function allows(string $perm): bool
    {
        foreach ((array) $this->perms as $p) {
            if ($p === '*' || $p === $perm || (str_ends_with($p, '.*') && str_starts_with($perm, substr($p, 0, -1)))) {
                return true;
            }
        }

        return false;
    }
}
