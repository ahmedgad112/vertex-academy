<?php

namespace App\Models;

use Database\Factories\AdminEmailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An email an admin sent from the portal to one or more users, kept as a history entry.
 */
#[Fillable(['sender_id', 'subject', 'body', 'audience', 'resets_passwords', 'recipient_count', 'sent_count', 'failed_count', 'finished_at'])]
class AdminEmail extends Model
{
    /** @use HasFactory<AdminEmailFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'resets_passwords' => 'boolean',
            'recipient_count' => 'integer',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * @return HasMany<AdminEmailRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(AdminEmailRecipient::class);
    }
}
