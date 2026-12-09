<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The last step of every sign-in (password or Google): either sign the user in now,
 * or, when they turned on two-factor authentication, ask for their authenticator code first.
 */
class LoginFlow
{
    public const SESSION_KEY = 'login.two_factor';

    /** How long the 2FA code screen stays valid after the password step, in seconds. */
    public const CHALLENGE_TTL = 600;

    public static function complete(Request $request, User $user, bool $remember = false): RedirectResponse
    {
        if ($user->hasTwoFactorEnabled()) {
            $request->session()->regenerate();
            $request->session()->put(self::SESSION_KEY, [
                'user_id' => $user->id,
                'remember' => $remember,
                'expires_at' => now()->addSeconds(self::CHALLENGE_TTL)->getTimestamp(),
            ]);

            return redirect()->route('two-factor.login');
        }

        return self::signIn($request, $user, $remember);
    }

    public static function signIn(Request $request, User $user, bool $remember = false): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        Auth::login($user, $remember);

        $request->session()->regenerate();

        StudentProfileReminder::resetForLogin($request);

        return redirect()->intended(route(Portal::homeRoute($user), absolute: false));
    }

    /**
     * The user waiting on the 2FA code screen, if the password step was passed recently.
     *
     * @return array{user: User, remember: bool}|null
     */
    public static function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending) || ($pending['expires_at'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        $user = User::query()->find($pending['user_id'] ?? null);

        if ($user === null || ! $user->is_active || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return ['user' => $user, 'remember' => (bool) ($pending['remember'] ?? false)];
    }
}
