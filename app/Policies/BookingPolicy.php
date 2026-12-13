<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Policies/BookingPolicy.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the authorization policy methods.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove who may view, pay, manage, cancel or review what: the
 *     access-control rules. I also reviewed, tested and debugged this file by hand before each
 *     commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\User;

/** A booking is seen by its customer, by the stylist it is with, and by admins. */
class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $user->isAdmin()
            || $booking->customer_id === $user->id
            || ($user->isStylist() && $booking->stylist_id === $user->stylist?->id);
    }

    /** Only the customer pays, and only while the booking is waiting for payment. */
    public function pay(User $user, Booking $booking): bool
    {
        return $booking->customer_id === $user->id && $booking->isAwaitingPayment();
    }

    /** The stylist the booking is with: accept, decline, complete, cancel. Unpaid holds are not theirs to see yet. */
    public function manage(User $user, Booking $booking): bool
    {
        return $user->isStylist()
            && $user->stylist !== null
            && $booking->stylist_id === $user->stylist->id
            && $booking->payment_status !== PaymentStatus::Unpaid;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->customer_id === $user->id && $booking->canBeCancelledByCustomer();
    }

    /** Only the customer, only once the appointment is completed, and only once. */
    public function review(User $user, Booking $booking): bool
    {
        return $booking->customer_id === $user->id
            && $booking->status === BookingStatus::Completed
            && ! $booking->review()->exists();
    }
}
