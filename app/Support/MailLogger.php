<?php

namespace App\Support;

use App\Models\MailLog;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Address;
use Throwable;

/**
 * Keeps a row for every email the site sends: who it went to, the subject, what kind it was and whether it went out.
 * The body is never stored (it can hold codes and passwords).
 */
class MailLogger
{
    private const HEADER = 'X-Vertex-Mail-Log';

    public static function register(): void
    {
        Event::listen(MessageSending::class, [self::class, 'sending']);
        Event::listen(MessageSent::class, [self::class, 'sent']);
    }

    public static function sending(MessageSending $event): void
    {
        try {
            $message = $event->message;
            /** @var Address|null $to */
            $to = $message->getTo()[0] ?? null;

            if ($to === null) {
                return;
            }

            $log = MailLog::query()->create([
                'to_email' => mb_substr($to->getAddress(), 0, 255),
                'to_name' => $to->getName() !== '' ? mb_substr($to->getName(), 0, 255) : null,
                'subject' => mb_substr((string) $message->getSubject(), 0, 255),
                'type' => self::typeOf($event->data),
                'status' => MailLog::SENDING,
            ]);

            $message->getHeaders()->addTextHeader(self::HEADER, (string) $log->id);
        } catch (Throwable $exception) {
            Log::warning('Mail log failed', ['message' => $exception->getMessage()]);
        }
    }

    public static function sent(MessageSent $event): void
    {
        $id = $event->message->getHeaders()->get(self::HEADER)?->getBodyAsString();

        if ($id !== null && ctype_digit($id)) {
            MailLog::query()->whereKey((int) $id)->update(['status' => MailLog::SENT, 'sent_at' => now()]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function typeOf(array $data): string
    {
        $class = $data['__laravel_notification'] ?? $data['__laravel_mailable'] ?? null;

        return is_string($class) ? class_basename($class) : 'Mail';
    }
}
