<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Booking/AdminBookingActions.php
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
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Notifications\BookingStatusChanged;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * The admin can set any booking and payment status (prototype "All bookings"), for
 * example to record a refund or fix a mistake. The stylist's time stays consistent:
 * cancelling or declining frees it, and bringing a booking back claims it again,
 * which fails if someone else has booked that time since.
 */
class AdminBookingActions
{
    public function __construct(private BookingService $bookings) {}

    public function update(Booking $booking, BookingStatus $status, PaymentStatus $payment): Booking
    {
        [$fresh, $statusChanged] = DB::transaction(function () use ($booking, $status, $payment) {
            $b = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();
            $statusChanged = $b->status !== $status;

            if ($b->payout_id && ($statusChanged || $b->payment_status !== $payment)) {
                throw new InvalidBookingAction("{$b->reference} was already paid out to the stylist, so it can no longer be changed.");
            }

            if ($statusChanged) {
                $this->changeStatus($b, $status);
            }

            $b->forceFill(['payment_status' => $payment])->save();

            return [$b, $statusChanged];
        });

        if ($statusChanged && $fresh->status !== BookingStatus::Pending) {
            $fresh->load('stylist');
            Notification::route('mail', $fresh->contact_email)->notify(new BookingStatusChanged($fresh));
        }

        return $fresh;
    }

    private function changeStatus(Booking $b, BookingStatus $to): void
    {
        if (in_array($to, [BookingStatus::Cancelled, BookingStatus::Declined], true)) {
            $this->bookings->cancel($b, ($to === BookingStatus::Declined ? 'Declined' : 'Cancelled').' by Visions.', $to);

            return;
        }

        // Coming back from cancelled or declined: the time must still be free.
        if ($b->slots()->doesntExist()) {
            try {
                DB::transaction(fn () => $this->bookings->claimSlots($b));
            } catch (UniqueConstraintViolationException) {
                throw new InvalidBookingAction("Another booking now holds that time, so {$b->reference} can't be brought back.");
            }
        }

        $b->forceFill([
            'status' => $to,
            'cancel_reason' => null,
            'cancelled_at' => null,
            'confirmed_at' => $to === BookingStatus::Pending ? null : ($b->confirmed_at ?? Date::now()),
            'completed_at' => $to === BookingStatus::Completed ? ($b->completed_at ?? Date::now()) : null,
        ])->save();
    }
}
