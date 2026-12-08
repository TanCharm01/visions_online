<?php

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
