<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A client cancelled. Sent to both sides: the stylist (her time is free again) and the
 * client (confirmation, with what will be refunded).
 */
class ClientCancelled extends Notification
{
    use Queueable;

    public function __construct(public Booking $booking, public bool $toStylist) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking;
        $when = $b->starts_at->format('l j F Y, g:i a');

        if ($this->toStylist) {
            return (new MailMessage)
                ->subject('Cancelled by the client: '.$b->reference)
                ->greeting('A booking was cancelled')
                ->line($b->contact_name.' cancelled '.$b->service_name.' on '.$when.'.')
                ->line('That time is open for new bookings again.')
                ->action('Open your bookings', route('studio.bookings.index'));
        }

        return (new MailMessage)
            ->subject('You cancelled '.$b->reference)
            ->greeting('Hello '.strtok($b->contact_name, ' ').',')
            ->line('Your '.$b->service_name.' with '.$b->stylist->business_name.' on '.$when.' is cancelled.')
            ->line($b->refundDue() > 0 ? 'Your payment of '.money($b->refundDue()).' will be refunded to the card or Cash App account you paid with.' : 'Nothing was charged.')
            ->action('View your booking', route('bookings.show', $b));
    }
}
