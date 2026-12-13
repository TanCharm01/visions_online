<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Livewire/Concerns/PagesThroughMonths.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Livewire component state, actions and render() method.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove how the calendar, search filters and availability editor
 *     should behave, from my prototype. I also reviewed, tested and debugged this file by hand
 *     before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Livewire\Concerns;

use Carbon\CarbonImmutable;

/**
 * Month paging shared by the customer calendar and the stylist's block-out calendar.
 * Paging runs from the current month to the month the booking window ends in
 * (prototype: current month plus three).
 */
trait PagesThroughMonths
{
    public int $monthOffset = 0;

    public function previousMonth(): void
    {
        $this->monthOffset = max(0, $this->monthOffset - 1);
    }

    public function nextMonth(): void
    {
        $this->monthOffset = min($this->lastMonthOffset(), $this->monthOffset + 1);
    }

    protected function monthStart(): CarbonImmutable
    {
        $this->monthOffset = max(0, min($this->lastMonthOffset(), $this->monthOffset));

        return CarbonImmutable::today()->startOfMonth()->addMonths($this->monthOffset);
    }

    protected function lastMonthOffset(): int
    {
        $today = CarbonImmutable::today();
        $last = $today->addDays((int) config('visions.booking.horizon_days'));

        return ($last->year - $today->year) * 12 + $last->month - $today->month;
    }

    /**
     * The days of the shown month, padded at the front so the 1st falls on its weekday.
     *
     * @return list<CarbonImmutable|null> null for the blank leading cells
     */
    protected function monthCells(): array
    {
        $start = $this->monthStart();
        $cells = array_fill(0, $start->dayOfWeek, null);

        for ($day = $start; $day->month === $start->month; $day = $day->addDay()) {
            $cells[] = $day;
        }

        return $cells;
    }
}
