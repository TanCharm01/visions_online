<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/SlotGeneratorTest.php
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

use App\Models\Stylist;
use App\Services\SlotGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow('2026-12-02 10:00'); // a Wednesday
    $this->slots = app(SlotGenerator::class);
});

afterEach(fn () => Carbon::setTestNow());

test('start times step by the configured interval and the whole service fits before last finish', function () {
    $stylist = Stylist::factory()->withHours([4], '09:00', '18:00')->withService(minutes: 360)->create();

    // Thursday 3 Dec: a 6-hour service can start 9:00 … 12:00 and still end by 18:00.
    expect($this->slots->startTimes($stylist, CarbonImmutable::parse('2026-12-03'), 360))
        ->toBe(['09:00', '10:00', '11:00', '12:00']);
});

test('steps by the appointment length when the interval is set to duration', function () {
    config(['visions.booking.slot_interval_minutes' => 'duration']);
    $stylist = Stylist::factory()->withHours([4], '09:00', '18:00')->create();

    expect($this->slots->startTimes($stylist, CarbonImmutable::parse('2026-12-03'), 180))
        ->toBe(['09:00', '12:00', '15:00']);
});

test('no start times on closed days, blocked dates, today or past the booking horizon', function () {
    $stylist = Stylist::factory()->withHours([0, 1, 2, 3, 4, 5, 6])->create();
    $stylist->blockedDates()->create(['date' => '2026-12-05']);
    $stylist->load('weeklyHours', 'blockedDates');

    expect($this->slots->startTimes($stylist, CarbonImmutable::parse('2026-12-05'), 120))->toBe([])  // blocked
        ->and($this->slots->startTimes($stylist, CarbonImmutable::parse('2026-12-02'), 120))->toBe([])  // today
        ->and($this->slots->startTimes($stylist, CarbonImmutable::parse('2026-11-30'), 120))->toBe([])  // past
        ->and($this->slots->startTimes($stylist, CarbonImmutable::parse('2027-06-01'), 120))->toBe([])  // beyond 90 days
        ->and($this->slots->startTimes($stylist, CarbonImmutable::parse('2026-12-04'), 120))->not->toBe([]);

    $closed = Stylist::factory()->withHours([1])->create(); // Mondays only
    expect($this->slots->startTimes($closed, CarbonImmutable::parse('2026-12-03'), 120))->toBe([]);
});

test('a service longer than the working day has no start times', function () {
    $stylist = Stylist::factory()->withHours([4], '10:00', '14:00')->create();

    expect($this->slots->startTimes($stylist, CarbonImmutable::parse('2026-12-03'), 300))->toBe([]);
});

test('next available skips closed and blocked days', function () {
    // Works Thursdays and Saturdays; Thursday 3 Dec is blocked.
    $stylist = Stylist::factory()->withHours([4, 6])->withService(minutes: 180)->create();
    $stylist->blockedDates()->create(['date' => '2026-12-03']);

    expect($this->slots->nextAvailableDate($stylist)?->toDateString())->toBe('2026-12-05');
});

test('next available is null when nothing opens in the search window', function () {
    $stylist = Stylist::factory()->withService()->create(); // no weekly hours at all

    expect($this->slots->nextAvailableDate($stylist))->toBeNull();
});
