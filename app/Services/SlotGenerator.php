<?php

namespace App\Services;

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
 * Existing bookings are taken into account from slice 4 onwards.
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
        $times = [];

        for ($t = $hours->startMinutes(); $t + $minutes <= $hours->endMinutes(); $t += $step) {
            $times[] = sprintf('%02d:%02d', intdiv($t, 60), $t % 60);
        }

        return $times;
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
