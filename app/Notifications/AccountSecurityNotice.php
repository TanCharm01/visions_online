<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Notifications/AccountSecurityNotice.php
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

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "Was this you?" emails when a password or email address changes, so the owner
 * notices if someone else took over the account.
 */
class AccountSecurityNotice extends Notification
{
    use Queueable;

    public const PASSWORD_CHANGED = 'password_changed';

    public const PASSWORD_RESET = 'password_reset';

    public const EMAIL_CHANGED = 'email_changed';

    public function __construct(public string $event, public ?string $newEmail = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject('Security notice for your Visions account');

        $mail = match ($this->event) {
            self::PASSWORD_CHANGED => $mail->line('The password for your Visions account was just changed. Other devices were signed out.'),
            self::PASSWORD_RESET => $mail->line('The password for your Visions account was just reset with an email link. All devices were signed out.'),
            self::EMAIL_CHANGED => $mail->line('The email address on your Visions account was changed to '.$this->newEmail.'.'),
            default => $mail->line('A security setting on your Visions account was changed.'),
        };

        return $mail
            ->line('If this was you, there is nothing to do.')
            ->line('If it was not you, reset your password straight away and contact the Visions team.')
            ->action('Reset my password', route('password.request'));
    }
}
