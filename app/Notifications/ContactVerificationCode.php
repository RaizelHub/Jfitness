<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactVerificationCode extends Notification
{
    public function __construct(public readonly string $code, private readonly int $minutes) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->mailer(config('contact.verification_mailer') ?: config('mail.default'))
            ->subject(config('app.name').' verification code')
            ->line('Your verification code is **'.$this->code.'**.')
            ->line('This code expires in '.$this->minutes.' minutes. If you did not request it, you can ignore this message.');
    }
}
