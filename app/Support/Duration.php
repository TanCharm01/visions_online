<?php

namespace App\Support;

use App\Models\WeeklyHour;

/** Human durations as the prototype writes them: "6 hrs", "2 hrs 30 min", "45 min". */
final class Duration
{
    public static function format(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        $parts = [];
        if ($h) {
            $parts[] = $h.' hr'.($h !== 1 ? 's' : '');
        }
        if ($m) {
            $parts[] = $m.' min';
        }

        return implode(' ', $parts) ?: '0 min';
    }

    /** "9:00 am" from "09:00" or minutes after midnight. */
    public static function clock(string|int $time): string
    {
        $minutes = is_int($time) ? $time : WeeklyHour::toMinutes($time);
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return (($h % 12) ?: 12).':'.str_pad((string) $m, 2, '0', STR_PAD_LEFT).($h < 12 ? ' am' : ' pm');
    }
}
