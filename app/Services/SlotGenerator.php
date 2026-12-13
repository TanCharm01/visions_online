<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Services/SlotGenerator.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the service class and its time and query calculations.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the availability and search rules (working hours, blocked
 *     dates, lead time, sorting). I also reviewed, tested and debugged this file by hand
 *     before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Services;

use App\Models\BookingSlot;
use App\Models\Stylist;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Works out the start times a stylist can offer on a day.
 *
 * A start time is offered when the day is a working day, the date is not blocked,
 * the date is inside the booking window, and the whole appointment fits before the
 * stylist's "last finish". Starts step by config('visions.booking.slot_interval_minutes')
 * (decision D3), or by the appointment length when that is set to 'duration'.
 *
 * Start times that would overlap time already held by a booking are left out. The
 * database lock in BookingService is the final word; this only hides taken times.
 */
class SlotGenerator
{
    /**
     * @return list<string> start times as "H:i"
     */
    public function startTimes(Stylist $stylist, CarbonInterface $date, int $minutes): array
    {
        if (! $this->isBookableDate($stylist, $date)) {
            return [];
        }

        $hours = $stylist->weeklyHours->firstWhere('weekday', $date->dayOfWeek);
        if (! $hours) {
            return [];
        }

        $step = $this->step($minutes);
        $busy = $this->busyMinutes($stylist, $date);
        $block = (int) config('visions.booking.slot_block_minutes');
        $times = [];

        for ($t = $hours->startMinutes(); $t + $minutes <= $hours->endMinutes(); $t += $step) {
            $clash = false;
            foreach ($busy as $b) {
                if ($b < $t + $minutes && $b + $block > $t) {
                    $clash = true;
                    break;
                }
            }
            if (! $clash) {
                $times[] = sprintf('%02d:%02d', intdiv($t, 60), $t % 60);
            }
        }

        return $times;
    }

    /**
     * Start of each held 30-minute block on the day, in minutes after midnight.
     *
     * @return list<int>
     */
    private function busyMinutes(Stylist $stylist, CarbonInterface $date): array
    {
        $day = CarbonImmutable::parse($date->toDateString());

        return BookingSlot::query()
            ->where('stylist_id', $stylist->id)
            ->where('slot_at', '>=', $day->format('Y-m-d H:i:s'))
            ->where('slot_at', '<', $day->addDay()->format('Y-m-d H:i:s'))
            ->whereHas('booking', fn ($q) => $q->holdingTime())
            ->pluck('slot_at')
            ->map(fn ($at) => $at->hour * 60 + $at->minute)
            ->all();
    }

    /** First day, from the earliest bookable day, with at least one start time. */
    public function nextAvailableDate(Stylist $stylist, ?int $minutes = null, int $searchDays = 35): ?CarbonImmutable
    {
        $stylist->loadMissing(['weeklyHours', 'blockedDates', 'activeServices']);
        $minutes ??= $stylist->shortestServiceMinutes();

        $day = $this->firstBookableDay();
        for ($i = 0; $i < $searchDays; $i++, $day = $day->addDay()) {
            if ($this->startTimes($stylist, $day, $minutes) !== []) {
                return $day;
            }
        }

        return null;
    }

    public function isBookableDate(Stylist $stylist, CarbonInterface $date): bool
    {
        $day = CarbonImmutable::parse($date->toDateString());
        $first = $this->firstBookableDay();

        if ($day->lt($first) || $day->gt($first->addDays((int) config('visions.booking.horizon_days')))) {
            return false;
        }

        return ! $stylist->blockedDates->contains(fn ($b) => $b->date->isSameDay($day));
    }

    public function firstBookableDay(): CarbonImmutable
    {
        return CarbonImmutable::today()->addDays((int) config('visions.booking.min_days_ahead', 1));
    }

    private function step(int $minutes): int
    {
        $interval = config('visions.booking.slot_interval_minutes');

        return $interval === 'duration' ? max(30, $minutes) : max(15, (int) $interval);
    }
}
