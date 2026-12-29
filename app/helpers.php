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

if (! function_exists('branding_asset_url')) {
    /** Resolve stored branding paths consistently for public portals and receipts. */
    function branding_asset_url(?string $path, ?string $fallback = null): ?string
    {
        $path = trim((string) $path);
        if ($path === '') $path = trim((string) $fallback);
        if ($path === '') return null;
        if (preg_match('~^(https?://|data:)~i', $path)) return $path;
        if (str_starts_with($path, '/')) return $path;
        if (str_starts_with($path, 'storage/')) return '/'.$path;
        return '/storage/'.ltrim($path, '/');
    }
}
