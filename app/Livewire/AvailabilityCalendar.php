<?php

namespace App\Livewire;

use App\Livewire\Concerns\PagesThroughMonths;
use App\Models\Stylist;
use App\Services\SlotGenerator;
use App\Support\Duration;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The live availability calendar on a stylist's profile (prototype "Availability" tab).
 *
 * The customer picks a service and hair length, which set the appointment length; then a
 * day, then a start time. A day is open only when at least one start time fits, so the
 * calendar never offers a day that turns out to be empty.
 *
 * The chosen date and time are announced with a "slot-picked" event for the booking card.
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

    public function updatedServiceId(): void
    {
        $this->revalidatePick();
    }

    public function updatedLength(): void
    {
        $this->revalidatePick();
    }

    public function pickDate(string $date, SlotGenerator $slots): void
    {
        $day = $this->parseDate($date);
        if (! $day || $slots->startTimes($this->stylist, $day, $this->minutes()) === []) {
            return; // closed, blocked, outside the window or nothing fits: ignore the click
        }

        $this->date = $day->toDateString();
        $this->time = null;
    }

    public function pickTime(string $time, SlotGenerator $slots): void
    {
        if (! $this->date || ! in_array($time, $this->startTimes($slots), true)) {
            return;
        }

        $this->time = $time;
        $this->dispatch('slot-picked', date: $this->date, time: $this->time, serviceId: $this->serviceId, length: $this->length);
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
