<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * A message an admin wrote in the portal, emailed to a user. Text is escaped; blank lines start new paragraphs and single line breaks are kept.
 */
class AdminMessage extends Notification
{
    private ?string $greetingName = null;

    public function __construct(public string $subject, public string $body) {}

    /**
     * Name to greet when the recipient is not a user account (e.g. a reply to a contact message).
     */
    public function greetingName(string $name): static
    {
        $this->greetingName = $name;

        return $this;
    }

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
            ->greeting(__('admin.emails.mail_greeting', ['name' => $this->greetingName ?? $notifiable->name ?? '']));

        foreach (preg_split('/\R{2,}/', Str::of($this->body)->trim()->toString()) ?: [] as $paragraph) {
            $message->line(new HtmlString(nl2br(e(trim($paragraph)), false)));
        }

        return $message->salutation(__('admin.emails.mail_signature', ['app' => config('app.name')]));
    }
}
