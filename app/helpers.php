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
