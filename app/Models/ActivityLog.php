<?php

namespace App\Models;

use App\Enums\ActivityAction;
use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'action',
        'target_type',
        'target_key',
        'target_label',
        'properties',
        'ip_address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ActivityAction::class,
            'properties' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array{id: int, action: string, action_label: string, group: string, details: array<string, mixed>, actor: string, target_type: ?string, target_key: ?string, target_label: ?string, ip_address: string, created_at: ?string, created_at_human: ?string}
     */
    public function toAdminArray(): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action->value,
            'action_label' => $this->action->label(),
            'group' => $this->action->group(),
            'details' => array_filter([
                'fields' => $this->properties['fields'] ?? null,
                'login' => $this->properties['login'] ?? null,
                'recipients' => $this->properties['recipients'] ?? null,
                'count' => $this->properties['count'] ?? null,
            ], fn ($value) => $value !== null && $value !== []),
            'actor' => $this->user?->name ?? __('admin.activity.unknown_actor'),
            'actor_id' => $this->user_id,
            'target_type' => $this->target_type,
            'target_key' => $this->target_key,
            'target_label' => $this->target_label,
            'ip_address' => $this->ip_address ?: __('admin.activity.unknown_ip'),
            'created_at' => $this->created_at?->toIso8601String(),
            'created_at_human' => $this->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
        ];
    }
}
