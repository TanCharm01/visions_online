<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Support/Duration.php
 * AI Contribution: 75% AI-Assisted | 25% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the small formatting helper functions.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the display formats (US dollars in cents, US phone numbers,
 *     hours and minutes). I also reviewed, tested and debugged this file by hand before each
 *     commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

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
