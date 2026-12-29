<?php

use App\Support\Money;
use App\Support\Settings;

if (! function_exists('setting')) {
    /** Read one business setting (falls back to config('spa.defaults')). */
    function setting(string $key, mixed $default = null): mixed
    {
        return Settings::get($key, $default);
    }
}

if (! function_exists('money')) {
    /** Format integer cents with the business currency symbol. */
    function money(int|float|null $cents, bool $symbol = true): string
    {
        return Money::fmt((int) round((float) $cents), $symbol);
    }
}

if (! function_exists('brand_image_url')) {
    /** Normalize uploaded branding paths, including PNG files, to a browser URL. */
    function brand_image_url(mixed $value, ?string $fallback = null): ?string
    {
        $path = trim((string) ($value ?? ''));
        if ($path === '') return $fallback;
        if (preg_match('~^(https?://|data:image/)~i', $path)) return $path;
        if (str_starts_with($path, 'storage/')) return asset('/'.$path);
        if (str_starts_with($path, '/storage/')) return url($path);
        if (str_starts_with($path, '/')) return url($path);
        return asset('/storage/'.ltrim($path, '/'));
    }
}

if (! function_exists('brand_image_url')) {
    /** Normalize uploaded branding paths, including PNG files, to a browser URL. */
    function brand_image_url(mixed $value, ?string $fallback = null): ?string
    {
        $path = trim((string) ($value ?? ''));
        if ($path === '') return $fallback;
        if (preg_match('~^(https?://|data:image/)~i', $path)) return $path;
        if (str_starts_with($path, 'storage/')) return asset('/'.$path);
        if (str_starts_with($path, '/storage/')) return url($path);
        if (str_starts_with($path, '/')) return url($path);
        return asset('/storage/'.ltrim($path, '/'));
    }
}
