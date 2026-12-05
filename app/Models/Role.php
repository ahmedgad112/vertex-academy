<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\RolePermissions;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['key', 'name', 'base_role', 'permissions', 'is_system'])]
class Role extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_system' => 'boolean',
        ];
    }

    public function baseRole(): UserRole
    {
        return UserRole::tryFrom($this->base_role ?: $this->key) ?? UserRole::Student;
    }

    /**
     * @return list<string>
     */
    public function permissionValues(): array
    {
        $values = collect($this->permissions ?? [])
            ->filter(fn ($value) => is_string($value))
            ->values()
            ->all();

        if ($values !== []) {
            return $values;
        }

        return RolePermissions::defaultValuesFor($this->baseRole());
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'key');
    }
}
