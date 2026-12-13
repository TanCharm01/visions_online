<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Models/Stylist.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Eloquent model, its scopes and its helper methods.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the rules the scopes encode (what counts as upcoming,
 *     payable, sold or listed) and the schema design in PLAN.md. I also reviewed, tested and
 *     debugged this file by hand before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Models;

use Database\Factories\StylistFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * A stylist's public page ("provider" in the prototype). One per stylist user.
 *
 * commission_rate, is_active, approved_at and the rating cache are set by trusted code
 * only (admin screens, seeders, Review events), so they are not mass-assignable.
 */
#[Fillable([
    'business_name', 'area', 'tagline', 'bio', 'offers_studio', 'offers_house_call',
    'travel_fee', 'coverage_areas',
])]
class Stylist extends Model
{
    /** @use HasFactory<StylistFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'offers_studio' => 'boolean',
            'offers_house_call' => 'boolean',
            'travel_fee' => 'integer',
            'commission_rate' => 'decimal:2',
            'is_active' => 'boolean',
            'rating_avg' => 'decimal:1',
            'review_count' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    // ----- relations -----

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->orderBy('sort')->orderBy('id');
    }

    public function activeServices(): HasMany
    {
        return $this->services()->where('is_active', true);
    }

    public function portfolioPhotos(): HasMany
    {
        return $this->hasMany(PortfolioPhoto::class)->orderBy('sort')->orderBy('id');
    }

    public function weeklyHours(): HasMany
    {
        return $this->hasMany(WeeklyHour::class)->orderBy('weekday');
    }

    public function blockedDates(): HasMany
    {
        return $this->hasMany(BlockedDate::class)->orderBy('date');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest()->latest('id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class)->latest('paid_at')->latest('id');
    }

    // ----- scopes -----

    /** Stylists customers can find and book. */
    public function scopeListed(Builder $query): void
    {
        $query->where('is_active', true)->whereHas('activeServices');
    }

    // ----- presentation helpers -----

    /** First name of the owner, e.g. "Book Naa". */
    public function firstName(): string
    {
        return $this->user?->firstName() ?? strtok($this->business_name, ' ');
    }

    public function initial(): string
    {
        return mb_substr($this->business_name, 0, 1);
    }

    public function ratingLabel(): string
    {
        return $this->review_count > 0 ? number_format((float) $this->rating_avg, 1) : 'New';
    }

    public function reviewCountLabel(): string
    {
        return $this->review_count.' '.str('review')->plural($this->review_count);
    }

    /** Lowest active service price, in cents. Uses a withMin() value when present. */
    public function fromPrice(): int
    {
        if (array_key_exists('active_services_min_price', $this->attributes)) {
            return (int) $this->attributes['active_services_min_price'];
        }

        return (int) $this->activeServices->min('price');
    }

    /** @return Collection<int, string> */
    public function coverageList(): Collection
    {
        return collect(explode(',', (string) $this->coverage_areas))
            ->map(fn ($area) => trim($area))
            ->filter()
            ->values();
    }

    /** Distinct categories of the active services, in catalogue order. */
    public function specialties(): Collection
    {
        $mine = $this->activeServices->pluck('category')->unique();

        return collect(config('visions.catalogue.categories'))->filter(fn ($c) => $mine->contains($c))->values();
    }

    /** Shortest active service, in minutes (used for "Next available"). */
    public function shortestServiceMinutes(): int
    {
        return (int) ($this->activeServices->min('duration_min') ?: 180);
    }

    /** Recompute the cached rating from review rows. */
    public function refreshRating(): void
    {
        $stats = $this->reviews()->reorder()->selectRaw('count(*) as n, avg(rating) as avg')->first();

        $this->forceFill([
            'review_count' => (int) $stats->n,
            'rating_avg' => $stats->n ? round((float) $stats->avg, 1) : null,
        ])->saveQuietly();
    }
}
