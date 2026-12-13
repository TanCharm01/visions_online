<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Livewire/BookingCard.php
 * AI Contribution: 65% AI-Assisted | 35% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the booking card component: service, length, add-on and mode
 *     selection, and continueToBooking().
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the booking options from the client's real menu, and the
 *     tampered-property cases I found. I also reviewed, tested and debugged this file by hand
 *     before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Livewire;

use App\Booking\PriceCalculator;
use App\Booking\Quote;
use App\Enums\BookingMode;
use App\Models\Stylist;
use App\Services\SlotGenerator;
use App\Support\Duration;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The sticky booking card on a stylist's profile: service, hair length, add-ons, where,
 * and the date and time picked on the calendar, with a live price breakdown.
 *
 * It tells the calendar when the appointment length changes ("quote-changed") and the
 * calendar answers with the pick that still fits ("slot-picked"). "Continue to booking"
 * re-checks everything on the server and opens checkout.
 */
class BookingCard extends Component
{
    #[Locked]
    public Stylist $stylist;

    public ?int $serviceId = null;

    public string $length = '';

    /** @var list<int> */
    public array $addonIds = [];

    public string $mode = 'studio';

    public ?string $date = null;

    public ?string $time = null;

    public ?string $error = null;

    public function mount(Stylist $stylist): void
    {
        $this->stylist = $stylist;
        $this->serviceId = $stylist->activeServices->first()?->id;
        $this->length = config('visions.catalogue.default_length');
        $this->mode = $stylist->offers_studio ? BookingMode::Studio->value : BookingMode::HouseCall->value;
    }

    public function updatedServiceId(): void
    {
        $this->addonIds = []; // add-ons belong to a service
        $this->quoteChanged();
    }

    public function setLength(string $length): void
    {
        if (array_key_exists($length, config('visions.catalogue.lengths'))) {
            $this->length = $length;
            $this->quoteChanged();
        }
    }

    public function toggleAddon(int $id): void
    {
        $this->addonIds = in_array($id, $this->addonIds, true)
            ? array_values(array_diff($this->addonIds, [$id]))
            : [...$this->addonIds, $id];
        $this->error = null;
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode;
        $this->error = null;
    }

    #[On('slot-picked')]
    public function slotPicked(?string $date = null, ?string $time = null): void
    {
        // Only a real calendar date and a real HH:MM time are kept; anything else is ignored.
        $validDate = $date !== null && Quote::parseStart($date, '00:00') !== null;
        $this->date = $validDate ? $date : null;
        $this->time = $validDate && $time !== null && Quote::parseStart($date, $time) !== null ? $time : null;
        $this->error = null;
    }

    public function continueToBooking(SlotGenerator $slots)
    {
        $user = auth()->user();
        if ($user && ! $user->isCustomer()) {
            $this->error = 'Bookings are made with a customer account. Log out and sign in as a customer to book.';

            return null;
        }

        try {
            $quote = Quote::fromInput($this->stylist, $this->input());
        } catch (InvalidArgumentException $e) {
            $this->error = $e->getMessage();

            return null;
        }

        if (! $quote->startsAt) {
            $this->error = 'Pick a date and start time on the calendar.';
            $this->dispatch('show-tab', tab: 'availability');

            return null;
        }

        $this->stylist->load(['weeklyHours', 'blockedDates']);
        if (! in_array($this->time, $slots->startTimes($this->stylist, $quote->startsAt, $quote->minutes()), true)) {
            $this->error = 'That time is no longer available. Please pick another.';
            $this->dispatch('quote-changed', serviceId: $this->serviceId, length: $this->length);

            return null;
        }

        // Guests are sent to log in or register by the route, then come straight back.
        return $this->redirectRoute('bookings.create', ['stylist' => $this->stylist, ...$quote->toQuery()]);
    }

    private function quoteChanged(): void
    {
        $this->error = null;
        $this->dispatch('quote-changed', serviceId: $this->serviceId, length: $this->length);
    }

    private function input(): array
    {
        return [
            'service' => $this->serviceId,
            'length' => $this->length,
            'addons' => $this->addonIds,
            'mode' => $this->mode,
            'date' => $this->date,
            'time' => $this->time,
        ];
    }

    public function render(PriceCalculator $prices): View
    {
        $this->stylist->loadMissing('activeServices.addons');

        $offered = array_filter([
            $this->stylist->offers_studio ? BookingMode::Studio->value : null,
            $this->stylist->offers_house_call ? BookingMode::HouseCall->value : null,
        ]);
        if (! in_array($this->mode, $offered, true)) {
            $this->mode = reset($offered) ?: BookingMode::Studio->value;
        }
        if (! array_key_exists($this->length, config('visions.catalogue.lengths'))) {
            $this->length = config('visions.catalogue.default_length');
        }

        try {
            $quote = Quote::fromInput($this->stylist, [...$this->input(), 'date' => null, 'time' => null]);
        } catch (InvalidArgumentException) {
            // A stale value (for example an add-on of another service): fall back to defaults.
            $this->addonIds = [];
            $this->serviceId = $this->stylist->activeServices->firstWhere('id', $this->serviceId)?->id ?? $this->stylist->activeServices->first()?->id;
            try {
                $quote = Quote::fromInput($this->stylist, [...$this->input(), 'date' => null, 'time' => null]);
            } catch (InvalidArgumentException) {
                $quote = null; // nothing bookable (no active services, or neither studio nor house calls)
            }
        }

        return view('livewire.booking-card', [
            'quote' => $quote,
            'price' => $quote ? $prices->price($quote) : null,
            'service' => $quote?->service,
            'lengths' => config('visions.catalogue.lengths'),
            'whenLabel' => $this->date
                ? CarbonImmutable::parse($this->date)->format('D j M').($this->time ? ' · '.Duration::clock($this->time) : ' · pick a time')
                : 'Choose date and time',
        ]);
    }
}
