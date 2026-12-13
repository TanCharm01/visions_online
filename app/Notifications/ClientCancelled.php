<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Notifications/ClientCancelled.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the mail notification class and its toMail() message.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the requirement to send this notice, which came from my
 *     security and cancellation reviews. I also reviewed, tested and debugged this file by
 *     hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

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
