<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Booking/Quote.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Quote value object: fromInput(), parseStart(), endsAt() and
 *     toQuery().
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove which inputs a quote may carry and the rule that tampered or
 *     out-of-range values are rejected rather than guessed. I also reviewed, tested and
 *     debugged this file by hand before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Booking;

use App\Enums\BookingMode;
use App\Models\Service;
use App\Models\ServiceAddon;
use App\Models\Stylist;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * What the customer is asking for: a service, a hair length, add-ons, where, and
 * (once picked) a start time. Built only through fromInput(), which refuses anything
 * that does not belong to this stylist, so the price can be trusted.
 */
final class Quote
{
    /**
     * @param  Collection<int, ServiceAddon>  $addons
     */
    private function __construct(
        public readonly Stylist $stylist,
        public readonly Service $service,
        public readonly string $length,
        public readonly Collection $addons,
        public readonly BookingMode $mode,
        public readonly ?CarbonImmutable $startsAt,
    ) {}

    /**
     * @param  array{service?: mixed, length?: mixed, addons?: mixed, mode?: mixed, date?: mixed, time?: mixed}  $input
     *
     * @throws InvalidArgumentException when a value is missing or not offered by this stylist
     */
    public static function fromInput(Stylist $stylist, array $input): self
    {
        $stylist->loadMissing('activeServices.addons');

        $service = $stylist->activeServices->firstWhere('id', (int) ($input['service'] ?? 0))
            ?? throw new InvalidArgumentException('Choose one of this stylist\'s services.');

        $length = (string) ($input['length'] ?? '');
        if (! array_key_exists($length, config('visions.catalogue.lengths'))) {
            throw new InvalidArgumentException('Choose a hair length.');
        }

        $ids = collect((array) ($input['addons'] ?? []))->map(fn ($id) => (int) $id)->unique();
        $addons = $service->addons->whereIn('id', $ids)->values();
        if ($addons->count() !== $ids->count()) {
            throw new InvalidArgumentException('One of the add-ons is not offered with this service.');
        }

        $mode = BookingMode::tryFrom((string) ($input['mode'] ?? ''))
            ?? throw new InvalidArgumentException('Choose studio or house call.');
        if (($mode === BookingMode::Studio && ! $stylist->offers_studio) || ($mode === BookingMode::HouseCall && ! $stylist->offers_house_call)) {
            throw new InvalidArgumentException('This stylist does not offer that.');
        }

        $startsAt = null;
        if (! empty($input['date']) || ! empty($input['time'])) {
            $startsAt = self::parseStart((string) ($input['date'] ?? ''), (string) ($input['time'] ?? ''))
                ?? throw new InvalidArgumentException('Choose a date and start time.');
        }

        return new self($stylist, $service, $length, $addons, $mode, $startsAt);
    }

    public static function parseStart(string $date, string $time): ?CarbonImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            return null;
        }
        $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', "$date $time");

        return $start && $start->format('Y-m-d H:i') === "$date $time" ? $start : null;
    }

    public function lengthOption(): array
    {
        return config('visions.catalogue.lengths.'.$this->length);
    }

    /** Appointment length: service plus the extra time for the hair length. */
    public function minutes(): int
    {
        return $this->service->duration_min + (int) $this->lengthOption()['minutes'];
    }

    public function endsAt(): ?CarbonImmutable
    {
        return $this->startsAt?->addMinutes($this->minutes());
    }

    /** Query string that rebuilds this quote (booking card → checkout). */
    public function toQuery(): array
    {
        return array_filter([
            'service' => $this->service->id,
            'length' => $this->length,
            'addons' => $this->addons->pluck('id')->all() ?: null,
            'mode' => $this->mode->value,
            'date' => $this->startsAt?->toDateString(),
            'time' => $this->startsAt?->format('H:i'),
        ], fn ($v) => $v !== null);
    }
}
