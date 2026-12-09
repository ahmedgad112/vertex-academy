<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emails the 6-digit code used to reset a forgotten password.
 */
class PasswordResetCode extends Notification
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
            ->subject(__('auth.otp.mail_subject', ['app' => config('app.name')]))
            ->greeting(__('auth.otp.mail_greeting', ['name' => $notifiable->name]))
            ->line(__('auth.otp.mail_intro'))
            ->line('# '.$this->code)
            ->line(__('auth.otp.mail_expires', ['minutes' => $this->validMinutes]))
            ->line(__('auth.otp.mail_ignore'));
    }
}
