<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Booking/StylistBookingActions.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the action classes that change a booking's status (accept, decline,
 *     complete, cancel, change) with transactions and notifications.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the booking life cycle: who may move a booking to which
 *     status, the cancellation reasons, and when the client is told. I also reviewed, tested
 *     and debugged this file by hand before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Booking;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Notifications\BookingStatusChanged;
use Closure;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * What a stylist can do with a booking:
 *
 *   paid request (pending) --accept--> confirmed --complete (once it has started)--> completed
 *                          --decline-> declined  (time freed, refund due)
 *   confirmed (future)     --cancel--> cancelled (time freed, refund due)
 *
 * Each change re-reads the booking under a row lock, so a customer cancelling at the
 * same moment cannot be overwritten. The customer is told by email after the commit.
 */
class StylistBookingActions
{
    public function __construct(private BookingService $bookings) {}

    public function accept(Booking $booking): Booking
    {
        return $this->change($booking, function (Booking $b) {
            if (! $b->isRequest()) {
                throw new InvalidBookingAction('Only new paid requests can be accepted.');
            }
            if (! $b->starts_at->isFuture()) {
                throw new InvalidBookingAction('This appointment time has already passed.');
            }

            $b->forceFill(['status' => BookingStatus::Confirmed, 'confirmed_at' => Date::now()])->save();
        });
    }

    public function decline(Booking $booking, ?string $reason = null): Booking
    {
        return $this->change($booking, function (Booking $b) use ($reason) {
            if (! $b->isRequest()) {
                throw new InvalidBookingAction('Only new paid requests can be declined.');
            }

            $this->bookings->cancel($b, $this->reason('Declined by the stylist', $reason), BookingStatus::Declined);
        });
    }

    public function complete(Booking $booking): Booking
    {
        return $this->change($booking, function (Booking $b) {
            if (! $b->canBeCompleted()) {
                throw new InvalidBookingAction('Only confirmed appointments that have started can be marked complete.');
            }

            $b->forceFill(['status' => BookingStatus::Completed, 'completed_at' => Date::now()])->save();
        });
    }

    public function cancel(Booking $booking, string $reason): Booking
    {
        return $this->change($booking, function (Booking $b) use ($reason) {
            if (! $b->canBeCancelledByStylist()) {
                throw new InvalidBookingAction('Only confirmed appointments that have not started can be cancelled.');
            }

            $this->bookings->cancel($b, $this->reason('Cancelled by the stylist', $reason));
        });
    }

    /** Run the change on a locked, fresh copy of the booking, then notify the customer. */
    private function change(Booking $booking, Closure $apply): Booking
    {
        $fresh = DB::transaction(function () use ($booking, $apply) {
            $locked = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();
            $apply($locked);

            return $locked;
        });

        $fresh->load('stylist');
        Notification::route('mail', $fresh->contact_email)->notify(new BookingStatusChanged($fresh));

        return $fresh;
    }

    private function reason(string $prefix, ?string $reason): string
    {
        $reason = trim((string) $reason);

        return $reason === '' ? $prefix.'.' : $prefix.': '.$reason;
    }
}
