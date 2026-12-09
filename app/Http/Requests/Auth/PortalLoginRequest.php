<?php

namespace App\Http\Requests\Auth;

use App\Enums\InstructorRequestStatus;
use App\Enums\UserRole;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PortalLoginRequest extends FormRequest
{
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
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'login' => __('auth.failed'),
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

        Auth::login($user, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());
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
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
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
