<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Notifications/PaymentReceived.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the mail notification class and its toMail() message.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove which events send email and the tone and wording of the
 *     messages. I also reviewed, tested and debugged this file by hand before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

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
