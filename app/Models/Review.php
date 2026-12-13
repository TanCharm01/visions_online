<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Models/Review.php
 * AI Contribution: 65% AI-Assisted | 35% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the model, casts and booted() hook that refreshes the stylist's
 *     rating.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the rating rules and how a reviewer's name is shown
 *     publicly. I also reviewed, tested and debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['rating', 'body', 'service_name'])]
class Review extends Model
{
    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    protected static function booted(): void
    {
        // Keep the stylist's cached rating and count in step with the review rows.
        static::saved(fn (Review $review) => $review->stylist?->refreshRating());
        static::deleted(fn (Review $review) => $review->stylist?->refreshRating());
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function stylist(): BelongsTo
    {
        return $this->belongsTo(Stylist::class);
    }

    /** "Ama M." — reviewers are shown by first name and initial. */
    public function reviewerName(): string
    {
        if ($this->customer?->name === \App\Auth\AccountDeletion::NAME) {
            return \App\Auth\AccountDeletion::NAME; // the client deleted their account
        }

        $parts = preg_split('/\s+/', trim((string) $this->customer?->name)) ?: [];
        $first = $parts[0] ?? 'Client';
        $last = count($parts) > 1 ? ' '.mb_substr(end($parts), 0, 1).'.' : '';

        return $first.$last;
    }
}
