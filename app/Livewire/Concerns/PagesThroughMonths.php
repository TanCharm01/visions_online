<?php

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
