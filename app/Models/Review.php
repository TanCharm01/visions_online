<?php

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
