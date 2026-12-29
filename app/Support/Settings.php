<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/** Business settings stored in the database, with config('spa.defaults') as the fallback. Cached per request cycle and in the cache store. */
class Settings
{
    private static ?array $all = null;

    public static function all(): array
    {
        if (self::$all !== null) {
            return self::$all;
        }
        $stored = [];
        try {
            $stored = Cache::remember('spa.settings', 300, function () {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::query()->get()->mapWithKeys(fn ($s) => [$s->key => $s->value['v'] ?? null])->all();
            });
        } catch (\Throwable) {
            $stored = [];
        }

        return self::$all = array_replace(config('spa.defaults', []), $stored);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();

        return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => ['v' => $value]]);
        self::flush();
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => ['v' => $v]]);
        }
        self::flush();
    }

    public static function flush(): void
    {
        self::$all = null;
        Cache::forget('spa.settings');
    }
}
