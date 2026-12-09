<?php

namespace App\Http\Requests\Auth;

use App\Enums\InstructorRequestStatus;
use App\Enums\UserRole;
use App\Models\StudentProfile;
use App\Models\User;
use App\Support\ActivityEvents;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PortalLoginRequest extends FormRequest
{
    /** Wrong passwords allowed per account before it is locked. */
    public const MAX_ATTEMPTS = 5;

    /** Wrong passwords allowed from one IP address, across all accounts. */
    public const MAX_ATTEMPTS_PER_IP = 20;

    /** How long a lockout lasts, in seconds (15 minutes). */
    public const LOCKOUT_SECONDS = 900;

    /** The account whose password was just verified; the controller decides whether to sign in now or ask for a 2FA code. */
    public ?User $authenticatedUser = null;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The portal (role) this login form belongs to.
     */
    public function portalRole(): UserRole
    {
        $portal = (string) $this->route('portal');

        // Login URLs still use /student/login; the stored role key is learner.
        return match ($portal) {
            'student', 'learner' => UserRole::Learner,
            default => UserRole::from($portal),
        };
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Authenticate the request against the portal it was submitted to.
     *
     * Students may sign in with their email or their ID / passport number.
     * Instructors and admins sign in with their email only.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $user = $this->resolveUser();

        if ($user === null || ! Hash::check($this->string('password')->toString(), $user->password)) {
            ActivityEvents::signInFailed($this->string('login')->toString(), $user);

            RateLimiter::hit($this->throttleKey(), self::LOCKOUT_SECONDS);
            RateLimiter::hit($this->ipThrottleKey(), self::LOCKOUT_SECONDS);

            $left = self::MAX_ATTEMPTS - RateLimiter::attempts($this->throttleKey());

            throw ValidationException::withMessages([
                'login' => $left > 0 && $left < self::MAX_ATTEMPTS
                    ? __('auth.failed').' '.__('auth.attempts_left', ['count' => $left])
                    : __('auth.failed'),
            ]);
        }

        if (! $user->is_active) {
            $requestStatus = $user->instructorProfile?->status;

            throw ValidationException::withMessages([
                'login' => match ($requestStatus) {
                    InstructorRequestStatus::Pending => __('auth.enrol.instructor_pending'),
                    InstructorRequestStatus::Rejected => __('auth.enrol.instructor_rejected'),
                    default => __('auth.deactivated'),
                },
            ]);
        }

        if ($user->roleBase() !== $this->portalRole()) {
            throw ValidationException::withMessages([
                'login' => __('auth.wrong_portal', ['portal' => $user->roleLabel()]),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        $this->authenticatedUser = $user;
    }

    /**
     * Find the account matching the submitted login identifier.
     */
    protected function resolveUser(): ?User
    {
        $login = trim($this->string('login')->toString());

        if (str_contains($login, '@')) {
            return User::query()->where('email', Str::lower($login))->first();
        }

        if ($this->portalRole() !== UserRole::Learner) {
            return null;
        }

        return StudentProfile::query()
            ->with('user')
            ->where('id_passport', Str::upper($login))
            ->first()
            ?->user;
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $key = match (true) {
            RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS) => $this->throttleKey(),
            RateLimiter::tooManyAttempts($this->ipThrottleKey(), self::MAX_ATTEMPTS_PER_IP) => $this->ipThrottleKey(),
            default => null,
        };

        if ($key === null) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($key);

        throw ValidationException::withMessages([
            'login' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Failed attempts from this IP address, whichever account they target.
     */
    public function ipThrottleKey(): string
    {
        return 'login-ip|'.$this->ip();
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower($this->string('login')->toString()).'|'.$this->portalRole()->value.'|'.$this->ip(),
        );
    }
}
