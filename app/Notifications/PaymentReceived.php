<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the customer: receipt, and the request has gone to the stylist. */
class PaymentReceived extends Notification
{
    use Queueable;

    public function __construct(public Booking $booking, public Payment $payment) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking;

        return (new MailMessage)
            ->subject('Payment received for '.$b->reference)
            ->greeting('Thank you, '.strtok($b->contact_name, ' ').'.')
            ->line('We received '.money($this->payment->amount).' by '.$this->payment->methodLabel().' for '.$b->service_name.' with '.$b->stylist->business_name.'.')
            ->line('Appointment: '.$b->starts_at->format('l j F Y, g:i a').'.')
            ->line($b->balanceDue() > 0 ? 'Balance on the day: '.money($b->balanceDue()).'.' : 'Nothing more to pay on the day.')
            ->line($b->stylist->business_name.' will confirm your booking shortly.')
            ->action('View your booking', route('bookings.show', $b));
    }
}
