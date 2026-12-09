<?php

namespace App\Models;

use Database\Factories\MailLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One email the site sent (codes, password resets, admin emails, replies). The body is never stored,
 * because it can hold one-time codes and passwords.
 */
#[Fillable(['to_email', 'to_name', 'subject', 'type', 'status', 'sent_at'])]
class MailLog extends Model
{
    /** @use HasFactory<MailLogFactory> */
    use HasFactory;

    public const SENDING = 'sending';

    public const SENT = 'sent';

    public const FAILED = 'failed';

    /** Minutes after which an email still "sending" is shown as failed. */
    public const STUCK_MINUTES = 10;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function displayStatus(): string
    {
        if ($this->status === self::SENDING && $this->created_at?->lt(now()->subMinutes(self::STUCK_MINUTES))) {
            return self::FAILED;
        }

        return $this->status;
    }
}
