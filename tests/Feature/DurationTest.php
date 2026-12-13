<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/DurationTest.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Pest test code: set-up with factories, HTTP calls and assertions.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the scenarios this file must prove (what each page and rule
 *     has to do for the client). I also reviewed, tested and debugged this file by hand before
 *     each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

use App\Support\Duration;

test('durations read like the prototype', function (int $minutes, string $text) {
    expect(Duration::format($minutes))->toBe($text);
})->with([
    [360, '6 hrs'],
    [390, '6 hrs 30 min'],
    [60, '1 hr'],
    [45, '45 min'],
]);

test('clock times use am and pm', function () {
    expect(Duration::clock('09:00'))->toBe('9:00 am')
        ->and(Duration::clock('18:30:00'))->toBe('6:30 pm')
        ->and(Duration::clock('12:00'))->toBe('12:00 pm')
        ->and(Duration::clock(0))->toBe('12:00 am');
});
