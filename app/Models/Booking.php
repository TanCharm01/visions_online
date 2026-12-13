<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Models/Booking.php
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

use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Date;

/**
 * A customer's appointment with a stylist. Created only by BookingService, which also
 * claims the time in booking_slots, so nothing on it is mass-assignable.
 */
class Booking extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'duration_min' => 'integer',
            'mode' => BookingMode::class,
            'status' => BookingStatus::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'integer',
            'travel_fee' => 'integer',
            'booking_fee' => 'integer',
            'total' => 'integer',
            'commission_rate' => 'decimal:2',
            'commission_amount' => 'integer',
            'stylist_earnings' => 'integer',
            'amount_due_now' => 'integer',
            'amount_paid' => 'integer',
            'expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    // ----- relations -----

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function stylist(): BelongsTo
    {
        return $this->belongsTo(Stylist::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(BookingAddon::class)->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(BookingSlot::class);
    }

    // ----- scopes -----

    /** Bookings that still hold the stylist's time: pending or confirmed, and not an expired unpaid hold. */
    public function scopeHoldingTime(Builder $query): void
    {
        $query->whereIn('status', BookingStatus::holding())
            ->where(fn ($q) => $q->where('payment_status', '!=', PaymentStatus::Unpaid->value)
                ->orWhereNull('expires_at')
                ->orWhere('expires_at', '>', Date::now()));
    }

    /** Unpaid bookings whose payment window has passed. */
    public function scopeExpiredHolds(Builder $query): void
    {
        $query->where('status', BookingStatus::Pending->value)
            ->where('payment_status', PaymentStatus::Unpaid->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', Date::now());
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->holdingTime()->where('starts_at', '>=', Date::now())->orderBy('starts_at');
    }

    /** What a stylist sees: bookings that were paid. Unpaid checkout holds stay private to the customer. */
    public function scopeForStudio(Builder $query): void
    {
        $query->where('payment_status', '!=', PaymentStatus::Unpaid->value);
    }

    /** Paid requests waiting for the stylist to accept or decline. */
    public function scopeRequests(Builder $query): void
    {
        $query->forStudio()->where('status', BookingStatus::Pending->value);
    }

    /** Completed, paid and not yet included in a payout to the stylist. */
    public function scopePayable(Builder $query): void
    {
        $query->where('status', BookingStatus::Completed->value)
            ->whereNull('payout_id')
            ->whereIn('payment_status', [PaymentStatus::DepositPaid->value, PaymentStatus::PaidInFull->value]);
    }

    /** Paid bookings that are going ahead or done: what counts as marketplace sales. */
    public function scopeSold(Builder $query): void
    {
        $query->forStudio()
            ->where('payment_status', '!=', PaymentStatus::Refunded->value)
            ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value, BookingStatus::Completed->value]);
    }

    // ----- state -----

    public function isHouseCall(): bool
    {
        return $this->mode === BookingMode::HouseCall;
    }

    public function isAwaitingPayment(): bool
    {
        return $this->payment_status === PaymentStatus::Unpaid && $this->status === BookingStatus::Pending;
    }

    public function canBeCancelledByCustomer(): bool
    {
        return in_array($this->status, BookingStatus::holding(), true) && $this->starts_at->isFuture();
    }

    /** A paid request the stylist has not answered yet. */
    public function isRequest(): bool
    {
        return $this->status === BookingStatus::Pending && $this->payment_status !== PaymentStatus::Unpaid;
    }

    /** Confirmed and already started (or done): the stylist can mark it complete. */
    public function canBeCompleted(): bool
    {
        return $this->status === BookingStatus::Confirmed && ! $this->starts_at->isFuture();
    }

    public function canBeCancelledByStylist(): bool
    {
        return $this->status === BookingStatus::Confirmed && $this->starts_at->isFuture();
    }

    /** Money the customer paid for a booking that will not happen. */
    public function refundDue(): int
    {
        return in_array($this->status, [BookingStatus::Cancelled, BookingStatus::Declined], true)
            && $this->payment_status !== PaymentStatus::Refunded
            ? $this->amount_paid
            : 0;
    }

    /** What Visions keeps: the commission plus the booking fee. */
    public function platformCut(): int
    {
        return $this->commission_amount + $this->booking_fee;
    }

    /**
     * What Visions owes the stylist once the booking is completed. Visions holds what the
     * client paid online; the stylist already took any balance in person on the day.
     */
    public function payoutDue(): int
    {
        return $this->amount_paid - $this->platformCut();
    }

    /** Status shown to the admin, which also sees unpaid checkout holds. */
    public function adminStatusLabel(): string
    {
        return $this->isAwaitingPayment() ? 'Awaiting payment' : ($this->isRequest() ? 'New request' : $this->status->label());
    }

    public function balanceDue(): int
    {
        return max(0, $this->total - $this->amount_paid);
    }

    public function whereLabel(): string
    {
        return $this->isHouseCall()
            ? 'House call: '.collect([$this->address_line, $this->address_area])->filter()->implode(', ')
            : 'At the studio, '.$this->stylist->area;
    }
}
