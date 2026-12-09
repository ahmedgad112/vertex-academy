<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\PasswordResetCodes;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Second "forgot password" step: the emailed 6-digit code plus the new password.
 */
class NewPasswordController extends Controller
{
    /** Wrong codes allowed per email before the code must be requested again. */
    public const MAX_ATTEMPTS = 5;

    public function create(Request $request): Response|RedirectResponse
    {
        $email = $request->session()->get(PasswordResetLinkController::SESSION_EMAIL);

        if (! is_string($email)) {
            return redirect()->route('password.request');
        }

        return Inertia::render('Auth/ResetPassword', [
            'email' => $email,
            'status' => session('status'),
            'codeLength' => 6,
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $email = $request->session()->get(PasswordResetLinkController::SESSION_EMAIL);

        if (! is_string($email)) {
            return redirect()->route('password.request');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $throttleKey = 'password-code-check|'.$email;

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'code' => __('auth.otp.too_many_attempts'),
            ]);
        }

        $user = PasswordResetCodes::consume($email, $validated['code']);

        if ($user === null) {
            RateLimiter::hit($throttleKey, 900);

            throw ValidationException::withMessages([
                'code' => __('auth.otp.invalid'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($user));

        $request->session()->forget(PasswordResetLinkController::SESSION_EMAIL);

        return redirect()->route('login')->with('status', __('auth.otp.reset_done'));
    }
}
