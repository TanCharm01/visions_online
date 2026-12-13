<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Livewire/AvailabilityCalendar.php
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

namespace App\Livewire;

use App\Livewire\Concerns\PagesThroughMonths;
use App\Models\Stylist;
use App\Services\SlotGenerator;
use App\Support\Duration;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The live availability calendar on a stylist's profile (prototype "Availability" tab).
 *
 * The service and hair length chosen on the booking card set the appointment length
 * ("quote-changed"); the customer then picks a day and a start time. A day is open only
 * when at least one start time fits, so the calendar never offers an empty day.
 *
 * The pick is announced with "slot-picked" for the booking card, also when a change of
 * service or length clears it.
 */
class AvailabilityCalendar extends Component
{
    use PagesThroughMonths;

    #[Locked]
    public Stylist $stylist;

    public ?int $serviceId = null;

    public string $length = '';

    /** Y-m-d */
    public ?string $date = null;

    /** H:i */
    public ?string $time = null;

    public function mount(Stylist $stylist): void
    {
        $this->stylist = $stylist;
        $this->serviceId = $stylist->activeServices->first()?->id;
        $this->length = config('visions.catalogue.default_length');
    }

    #[On('quote-changed')]
    public function quoteChanged(?int $serviceId = null, ?string $length = null): void
    {
        $this->serviceId = $serviceId;
        $this->length = (string) $length;
        $this->revalidatePick();
        $this->announce();
    }

    public function pickDate(string $date, SlotGenerator $slots): void
    {
        $day = $this->parseDate($date);
        if (! $day || $slots->startTimes($this->stylist, $day, $this->minutes()) === []) {
            return; // closed, blocked, outside the window or nothing fits: ignore the click
        }

        $this->date = $day->toDateString();
        $this->time = null;
        $this->announce();
    }

    public function pickTime(string $time, SlotGenerator $slots): void
    {
        if (! $this->date || ! in_array($time, $this->startTimes($slots), true)) {
            return;
        }

        $this->time = $time;
        $this->announce();
    }

    private function announce(): void
    {
        $this->dispatch('slot-picked', date: $this->date, time: $this->time);
    }

    /** Appointment length: the service plus the extra time for the chosen hair length. */
    public function minutes(): int
    {
        $service = $this->service();
        $length = config('visions.catalogue.lengths.'.$this->length);

        return ($service?->duration_min ?? $this->stylist->shortestServiceMinutes()) + (int) ($length['minutes'] ?? 0);
    }

    private function service()
    {
        return $this->stylist->activeServices->firstWhere('id', $this->serviceId);
    }

    /** @return list<string> */
    private function startTimes(SlotGenerator $slots): array
    {
        $day = $this->date ? $this->parseDate($this->date) : null;

        return $day ? $slots->startTimes($this->stylist, $day, $this->minutes()) : [];
    }

    /** After the service or length changes, keep the pick only if it still fits. */
    private function revalidatePick(): void
    {
        if (! $this->service()) {
            $this->serviceId = $this->stylist->activeServices->first()?->id;
        }
        if (! array_key_exists($this->length, config('visions.catalogue.lengths'))) {
            $this->length = config('visions.catalogue.default_length');
        }

        $times = $this->startTimes(app(SlotGenerator::class));
        if ($times === []) {
            $this->date = null;
            $this->time = null;
        } elseif ($this->time && ! in_array($this->time, $times, true)) {
            $this->time = null;
        }
    }

    private function parseDate(string $date): ?CarbonImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $date);
        } catch (\Throwable) {
            return null;
        }
    }

    public function render(SlotGenerator $slots): View
    {
        $this->stylist->loadMissing(['activeServices', 'weeklyHours', 'blockedDates']);
        $minutes = $this->minutes();

        $days = array_map(function (?CarbonImmutable $day) use ($slots, $minutes) {
            if (! $day) {
                return null;
            }
            $open = $slots->startTimes($this->stylist, $day, $minutes) !== [];

            return [
                'key' => $day->toDateString(),
                'n' => $day->day,
                'open' => $open,
                'selected' => $this->date === $day->toDateString(),
                'aria' => $day->format('l j F Y').($open ? ', available' : ', unavailable'),
            ];
        }, $this->monthCells());

        return view('livewire.availability-calendar', [
            'days' => $days,
            'title' => $this->monthStart()->format('F Y'),
            'canGoBack' => $this->monthOffset > 0,
            'canGoForward' => $this->monthOffset < $this->lastMonthOffset(),
            'durationLabel' => Duration::format($minutes),
            'times' => $this->startTimes($slots),
            'dateLabel' => $this->date ? CarbonImmutable::parse($this->date)->format('l j F') : null,
            'lengths' => config('visions.catalogue.lengths'),
        ]);
    }
}
