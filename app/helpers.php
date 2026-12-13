<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/helpers.php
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

use App\Support\Money;

if (! function_exists('money')) {
    /** Format cents as "$1,050". */
    function money(int $minor): string
    {
        return Money::format($minor);
    }
}
