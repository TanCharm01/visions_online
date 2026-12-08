<?php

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
