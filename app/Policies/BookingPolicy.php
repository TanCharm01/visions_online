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

    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->customer_id === $user->id && $booking->canBeCancelledByCustomer();
    }
}
