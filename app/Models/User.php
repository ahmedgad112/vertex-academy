<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Support\RolePermissions;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'role', 'is_active', 'permission_overrides'])]
#[Hidden(['password', 'admin_password', 'remember_token', 'certificate_token', 'two_factor_secret', 'two_factor_recovery_codes', 'google_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'admin_password' => 'encrypted',
            'is_active' => 'boolean',
            'permission_overrides' => 'array',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Every plain password set on the account (by an admin, the user, a reset or registration) is also kept, encrypted,
     * so an admin can email it with {password}. A password that arrives already hashed can't be kept, so the copy is dropped.
     */
    public function setAttribute($key, $value)
    {
        if ($key === 'password' && is_string($value) && $value !== '') {
            parent::setAttribute('admin_password', Hash::isHashed($value) ? null : $value);
        }

        return parent::setAttribute($key, $value);
    }

    /**
     * Keep (encrypted) the password an admin set for this account, so it can be sent to the user with {password}.
     */
    public function rememberAdminPassword(string $password): void
    {
        $this->forceFill(['admin_password' => $password])->saveQuietly();
    }

    /**
     * Two-factor sign-in is on once the user has confirmed a code from their authenticator app.
     */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    protected function role(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value !== null && UserRole::tryFrom($value) ? UserRole::from($value) : $value,
            set: fn (UserRole|string $value) => $value instanceof UserRole ? $value->value : $value,
        );
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function roleDefinition(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role', 'key');
    }

    /**
     * @return HasOne<StudentProfile, $this>
     */
    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    /**
     * @return HasOne<InstructorProfile, $this>
     */
    public function instructorProfile(): HasOne
    {
        return $this->hasOne(InstructorProfile::class);
    }

    /**
     * @return BelongsToMany<Course, $this>
     */
    public function instructedCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_instructor')->withTimestamps();
    }

    /**
     * @return HasMany<Certificate, $this>
     */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /**
     * The random, permanent token that identifies the student on the public certificates page.
     * It is created the first time it is needed and never changes afterwards.
     */
    public function ensureCertificateToken(): string
    {
        if ($this->certificate_token === null) {
            $this->forceFill(['certificate_token' => Str::random(32)])->save();
        }

        return $this->certificate_token;
    }

    public function photoUrl(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return asset('storage/'.$this->photo_path);
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function isAdmin(): bool
    {
        return $this->roleBase() === UserRole::Admin;
    }

    public function isInstructor(): bool
    {
        return $this->roleBase() === UserRole::Instructor;
    }

    public function isLearner(): bool
    {
        return $this->roleBase() === UserRole::Learner;
    }

    public function isStudent(): bool
    {
        return $this->isLearner();
    }

    public function hasRole(UserRole|string ...$roles): bool
    {
        return collect($roles)->contains(function (UserRole|string $role): bool {
            if ($role instanceof UserRole) {
                return $this->roleBase() === $role;
            }

            return $this->roleKey() === $role;
        });
    }

    public function hasPermission(Permission|string $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $permission = $permission instanceof Permission
            ? $permission
            : Permission::from($permission);

        $overrides = $this->permissionOverrides();

        if (array_key_exists($permission->value, $overrides)) {
            return (bool) $overrides[$permission->value];
        }

        return RolePermissions::roleHas($this->roleKey(), $permission);
    }

    /**
     * Effective permissions after applying per-user overrides on top of the role.
     *
     * @return list<string>
     */
    public function permissionValues(): array
    {
        if (! $this->is_active) {
            return [];
        }

        $permissions = collect(RolePermissions::valuesForRoleKey($this->roleKey()));

        foreach ($this->permissionOverrides() as $permission => $allowed) {
            if ($allowed) {
                $permissions->push($permission);

                continue;
            }

            $permissions = $permissions->reject(fn (string $value) => $value === $permission);
        }

        return $permissions->unique()->values()->all();
    }

    /**
     * Per-user allow/deny map keyed by permission value. Missing keys inherit the role.
     *
     * @return array<string, bool>
     */
    public function permissionOverrides(): array
    {
        $overrides = $this->permission_overrides ?? [];

        if (! is_array($overrides)) {
            return [];
        }

        $normalized = [];

        foreach ($overrides as $permission => $allowed) {
            if (! is_string($permission) || Permission::tryFrom($permission) === null) {
                continue;
            }

            $normalized[$permission] = (bool) $allowed;
        }

        return $normalized;
    }

    public function portalRouteName(): string
    {
        return $this->roleBase()->portalRoute();
    }

    public function roleBase(): UserRole
    {
        $base = $this->roleDefinition?->base_role ?: $this->roleKey();

        return UserRole::tryFrom($base) ?? UserRole::Learner;
    }

    public function roleLabel(): string
    {
        $definition = $this->roleDefinition;

        if ($definition?->is_system) {
            return $this->roleBase()->label();
        }

        return $definition?->name ?? $this->roleBase()->label();
    }

    public function roleKey(): string
    {
        return $this->role instanceof UserRole ? $this->role->value : (string) $this->role;
    }
}
