<?php

namespace App\Notifications;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the customer: the stylist accepted, declined, cancelled or completed the booking. */
class BookingStatusChanged extends Notification
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking;
        $stylist = $b->stylist->business_name;
        $when = $b->starts_at->format('l j F Y, g:i a');

        $mail = (new MailMessage)->greeting('Hello '.strtok($b->contact_name, ' ').',');

        match ($b->status) {
            BookingStatus::Confirmed => $mail->subject('Confirmed: '.$b->reference)
                ->line("{$stylist} confirmed your {$b->service_name} on {$when}.")
                ->line($b->balanceDue() > 0 ? 'Balance on the day: '.money($b->balanceDue()).'.' : 'Nothing more to pay on the day.'),
            BookingStatus::Declined, BookingStatus::Cancelled => $mail->subject(ucfirst($b->status->value).': '.$b->reference)
                ->line("{$stylist} can no longer take your {$b->service_name} on {$when}.")
                ->line($b->cancel_reason)
                ->line($b->refundDue() > 0 ? 'Your payment of '.money($b->refundDue()).' will be refunded.' : 'Nothing was charged.'),
            BookingStatus::Completed => $mail->subject('Thank you for visiting '.$stylist)
                ->line("Your {$b->service_name} with {$stylist} is complete. We hope you love it."),
            default => $mail->subject('Update on '.$b->reference)->line('Your booking was updated.'),
        };

        return $mail->action('View your booking', route('bookings.show', $b));
    }
}
