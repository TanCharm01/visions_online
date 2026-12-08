<?php

namespace App\Policies;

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

    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->customer_id === $user->id && $booking->canBeCancelledByCustomer();
    }
}
