<?php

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
