<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Services/StylistDirectory.php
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

use App\Models\Stylist;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Finds listed stylists for the public pages and works out the "Next available" date
 * shown on each card. Filtering happens in the database; sorting by rating or by
 * soonest date happens here because it needs computed values.
 */
class StylistDirectory
{
    public const SORTS = [
        'rec' => 'Recommended',
        'rate' => 'Top rated',
        'lo' => 'Price: low to high',
        'soon' => 'Soonest available',
    ];

    /** Top of the "Up to" price slider, in dollars. At this value the price filter is off. */
    public const PRICE_SLIDER_MAX = 400;

    public const PRICE_SLIDER_MIN = 100;

    /** @var array<int, CarbonImmutable|null> */
    private array $next = [];

    public function __construct(private SlotGenerator $slots) {}

    public function query(): Builder
    {
        return Stylist::query()
            ->listed()
            ->with(['user', 'activeServices', 'weeklyHours', 'blockedDates'])
            ->withMin('activeServices', 'price')
            ->orderBy('id');
    }

    /** Every listed stylist, in sign-up order. */
    public function all(): Collection
    {
        return $this->query()->get();
    }

    /**
     * @param  array{q?: string, mode?: string, area?: string, max?: int, category?: string, sort?: string}  $f
     */
    public function search(array $f): Collection
    {
        $q = trim($f['q'] ?? '');
        $mode = $f['mode'] ?? '';
        $area = $f['area'] ?? '';
        $category = $f['category'] ?? '';
        $max = (int) ($f['max'] ?? self::PRICE_SLIDER_MAX);

        $results = $this->query()
            ->when($category !== '', fn ($query) => $query->whereHas('activeServices', fn ($s) => $s->where('category', $category)))
            ->when($mode === 'studio', fn ($query) => $query->where('offers_studio', true))
            ->when($mode === 'house', fn ($query) => $query->where('offers_house_call', true))
            ->when($area !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('area', $area)
                ->orWhere(fn ($h) => $h->where('offers_house_call', true)->where('coverage_areas', 'like', '%'.$area.'%'))))
            // "From" price is the cheapest active service, so "from <= max" means any active service <= max.
            ->when($max < self::PRICE_SLIDER_MAX, fn ($query) => $query->whereHas('activeServices', fn ($s) => $s->where('price', '<=', $max * 100)))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.$q.'%'; // area and q are bound parameters; wildcards in q only widen the match
                // A place name finds stylists based there, or travelling there on house calls.
                $query->where(fn ($w) => $w
                    ->where('business_name', 'like', $like)
                    ->orWhere('area', 'like', $like)
                    ->orWhere(fn ($h) => $h->where('offers_house_call', true)->where('coverage_areas', 'like', $like))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like))
                    ->orWhereHas('activeServices', fn ($s) => $s->where('name', 'like', $like)));
            })
            ->get();

        return $this->sort($results, $f['sort'] ?? 'rec');
    }

    public function sort(Collection $stylists, string $sort): Collection
    {
        $score = fn (Stylist $s) => (float) $s->rating_avg * 10 + $s->review_count / 100;

        $sorted = match ($sort) {
            'rate' => $stylists->sortBy([fn ($a, $b) => (float) $b->rating_avg <=> (float) $a->rating_avg, fn ($a, $b) => $b->review_count <=> $a->review_count]),
            'lo' => $stylists->sortBy([fn ($a, $b) => $a->fromPrice() <=> $b->fromPrice()]),
            'soon' => $stylists->sortBy([fn ($a, $b) => $this->daysUntilNext($a) <=> $this->daysUntilNext($b)]),
            default => $stylists->sortBy([fn ($a, $b) => $score($b) <=> $score($a)]),
        };

        return $sorted->values();
    }

    public function nextAvailable(Stylist $stylist): ?CarbonImmutable
    {
        return $this->next[$stylist->id] ??= $this->slots->nextAvailableDate($stylist);
    }

    /** Label for cards: "Sat 5 Dec" or "No dates". */
    public function nextLabel(Stylist $stylist): string
    {
        return $this->nextAvailable($stylist)?->format('D j M') ?? 'No dates';
    }

    private function daysUntilNext(Stylist $stylist): int
    {
        $next = $this->nextAvailable($stylist);

        return $next ? (int) $this->slots->firstBookableDay()->diffInDays($next) : PHP_INT_MAX;
    }
}
