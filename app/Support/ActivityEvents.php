<?php

namespace App\Support;

use App\Enums\ActivityAction;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;

/**
 * Writes sign-in, sign-out, registration and password events into the activity log.
 */
class ActivityEvents
{
    public static function register(): void
    {
        Event::listen(Login::class, fn (Login $event) => self::forUser(ActivityAction::SignedIn, $event->user));
        Event::listen(Logout::class, fn (Logout $event) => self::forUser(ActivityAction::SignedOut, $event->user));
        Event::listen(Registered::class, fn (Registered $event) => self::forUser(ActivityAction::AccountRegistered, $event->user));
        Event::listen(PasswordReset::class, fn (PasswordReset $event) => self::forUser(ActivityAction::PasswordReset, $event->user));
        Event::listen(Lockout::class, fn (Lockout $event) => ActivityLogger::record(
            ActivityAction::AccountLocked,
            'login',
            null,
            self::loginIdentifier($event->request->input('login') ?? $event->request->input('email')),
        ));
    }

    /**
     * A wrong password or unknown account on a sign-in form.
     */
    public static function signInFailed(?string $login, ?User $user): void
    {
        ActivityLogger::record(
            ActivityAction::SignInFailed,
            $user ? 'user' : 'login',
            $user ? (string) $user->getKey() : null,
            $user?->name ?? self::loginIdentifier($login),
            array_filter(['login' => self::loginIdentifier($login)]),
        );
    }

    private static function forUser(ActivityAction $action, mixed $user): void
    {
        if (! $user instanceof User) {
            return;
        }

        ActivityLogger::record($action, 'user', (string) $user->getKey(), $user->name, actor: $user);
    }

    private static function loginIdentifier(mixed $login): ?string
    {
        return is_string($login) && $login !== '' ? mb_substr(trim($login), 0, 120) : null;
    }
}
