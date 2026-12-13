<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Notifications/ApplicationDecided.php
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

use App\Enums\ApplicationStatus;
use App\Models\StylistApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the applicant: her Become-a-stylist application was approved or not. */
class ApplicationDecided extends Notification
{
    use Queueable;

    public function __construct(public StylistApplication $application) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $a = $this->application;
        $mail = (new MailMessage)->greeting('Hello '.strtok($a->owner_name, ' ').',');

        if ($a->status === ApplicationStatus::Approved) {
            return $mail->subject('Welcome to Visions, '.$a->business_name)
                ->line('Your application was approved. Your stylist dashboard is ready.')
                ->line('Add your services, prices and working hours, and your page goes live for clients to book.')
                ->action('Open my dashboard', route('studio.overview'));
        }

        return $mail->subject('Your Visions application')
            ->line('Thank you for applying. We are not able to approve your application right now.')
            ->lineIf((bool) $a->decision_note, (string) $a->decision_note)
            ->line('You are welcome to apply again later.');
    }
}
