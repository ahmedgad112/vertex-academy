<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\LoginFlow;
use App\Support\TwoFactorAuthenticator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Second sign-in step for users who turned on two-factor authentication.
 */
class TwoFactorChallengeController extends Controller
{
    public const MAX_ATTEMPTS = 5;

    public function create(Request $request): Response|RedirectResponse
    {
        if (LoginFlow::pending($request) === null) {
            return redirect()->route('login');
        }

        return Inertia::render('Auth/TwoFactorChallenge');
    }

    public function store(Request $request, TwoFactorAuthenticator $authenticator): RedirectResponse
    {
        $pending = LoginFlow::pending($request);

        if ($pending === null) {
            return redirect()->route('login')->with('status', __('auth.two_factor.expired'));
        }

        $validated = $request->validate([
            'code' => ['nullable', 'required_without:recovery_code', 'string', 'max:12'],
            'recovery_code' => ['nullable', 'required_without:code', 'string', 'max:32'],
        ]);

        $user = $pending['user'];
        $throttleKey = 'two-factor|'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $request->session()->forget(LoginFlow::SESSION_KEY);

            return redirect()->route('login')->with('status', __('auth.two_factor.too_many'));
        }

        $passed = filled($validated['code'] ?? null)
            ? $authenticator->verify($user, $user->two_factor_secret, $validated['code'])
            : $authenticator->useRecoveryCode($user, $validated['recovery_code']);

        if (! $passed) {
            RateLimiter::hit($throttleKey, 900);

            throw ValidationException::withMessages([
                filled($validated['code'] ?? null) ? 'code' : 'recovery_code' => __('auth.two_factor.invalid'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        return LoginFlow::signIn($request, $user, $pending['remember']);
    }
}
