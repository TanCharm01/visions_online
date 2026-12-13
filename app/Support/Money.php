<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Support/Money.php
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
