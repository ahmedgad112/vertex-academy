<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emails the 6-digit code that confirms the address on the enrol form.
 */
class EmailVerificationCode extends Notification
{
    public function __construct(public string $code, public int $validMinutes) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('auth.enrol.code.mail_subject', ['app' => config('app.name')]))
            ->greeting(__('auth.enrol.code.mail_greeting'))
            ->line(__('auth.enrol.code.mail_intro'))
            ->line('# '.$this->code)
            ->line(__('auth.otp.mail_expires', ['minutes' => $this->validMinutes]))
            ->line(__('auth.enrol.code.mail_ignore'));
    }
}
