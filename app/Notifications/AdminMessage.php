<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * A message an admin wrote in the portal, emailed to a user. Blank lines start new paragraphs.
 */
class AdminMessage extends Notification
{
    public function __construct(public string $subject, public string $body) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->subject)
            ->greeting(__('admin.emails.mail_greeting', ['name' => $notifiable->name]));

        foreach (preg_split('/\R{2,}/', Str::of($this->body)->trim()->toString()) ?: [] as $paragraph) {
            $message->line(trim($paragraph));
        }

        return $message->salutation(__('admin.emails.mail_signature', ['app' => config('app.name')]));
    }
}
