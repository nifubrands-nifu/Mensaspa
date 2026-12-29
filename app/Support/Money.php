<?php

namespace App\Support;

class Money
{
    public static function symbol(): string
    {
        return (string) Settings::get('currency_symbol', config('spa.currency_symbol'));
    }

    public static function fmt(int $cents, bool $symbol = true): string
    {
        $neg = $cents < 0;
        $s = number_format(abs($cents) / 100, 2);
        if (str_ends_with($s, '.00')) {
            $s = substr($s, 0, -3);
        }

        return ($neg ? '-' : '').($symbol ? self::symbol().' ' : '').$s;
    }

    /** "1,250.50" or "1250.5" typed by a person -> 125050 */
    public static function toCents(mixed $v): int
    {
        if ($v === null || $v === '') {
            return 0;
        }
        $clean = preg_replace('/[^0-9.\-]/', '', (string) $v);

        return (int) round(((float) $clean) * 100);
    }

    /** Half-up percentage of an amount in cents. */
    public static function pct(int $cents, float $percent): int
    {
        return (int) round($cents * $percent / 100, 0, PHP_ROUND_HALF_UP);
    }
}
