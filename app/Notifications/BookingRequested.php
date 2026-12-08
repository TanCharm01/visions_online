<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the stylist: a paid booking request is waiting for her to accept or decline. */
class BookingRequested extends Notification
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

        return (new MailMessage)
            ->subject('New booking request '.$b->reference)
            ->greeting('New booking request')
            ->line($b->contact_name.' booked '.$b->service_name.' ('.$b->length_label.') on '.$b->starts_at->format('l j F, g:i a').'.')
            ->line($b->isHouseCall() ? 'House call: '.$b->address_line.', '.$b->address_area.'.' : 'At your studio.')
            ->line('Paid so far: '.money($b->amount_paid).' of '.money($b->total).'. Your earnings: '.money($b->stylist_earnings).'.')
            ->action('Open your dashboard', route('studio.overview'));
    }
}
