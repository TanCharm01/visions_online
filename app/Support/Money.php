<?php

namespace App\Support;

/**
 * All amounts are stored as integers in minor units (cents).
 * Formatted as "$1,050"; cents are shown only when present ("$37.50").
 */
final class Money
{
    public static function format(int $minor): string
    {
        $symbol = config('visions.currency.symbol', '$');
        $units = (int) config('visions.currency.minor_units', 100);
        $negative = $minor < 0;
        $minor = abs($minor);

        $decimals = $minor % $units === 0 ? 0 : 2;
        $amount = number_format($minor / $units, $decimals, '.', ',');

        return ($negative ? '-' : '').$symbol.$amount;
    }

    /** Convert a major-unit amount typed by a user (e.g. "650" or "650.50") to cents. */
    public static function toMinor(string|int|float $major): int
    {
        return (int) round(((float) $major) * (int) config('visions.currency.minor_units', 100));
    }

    /** Percentage of an amount, rounded to the nearest cent. */
    public static function percent(int $minor, int|float $percent): int
    {
        return (int) round($minor * $percent / 100);
    }
}
