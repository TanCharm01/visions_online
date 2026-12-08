<?php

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
