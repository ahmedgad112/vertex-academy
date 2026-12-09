<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\PasswordResetCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Second "forgot password" step: checks the emailed 6-digit code. A right code unlocks
 * the new-password screen for a few minutes; the code itself is used up at once.
 */
class PasswordResetCodeController extends Controller
{
    /** Session key holding the account whose code was confirmed. */
    public const SESSION_VERIFIED = 'password_reset_verified';

    /** Wrong codes allowed per email; the next one voids the code and locks checks for 15 minutes. */
    public const MAX_ATTEMPTS = 3;

    /** Minutes the new-password screen stays open after the code is confirmed. */
    public const VERIFIED_MINUTES = 10;

    public function create(Request $request): Response|RedirectResponse
    {
        $email = $request->session()->get(PasswordResetLinkController::SESSION_EMAIL);

        if (! is_string($email)) {
            return redirect()->route('password.request');
        }

        return Inertia::render('Auth/VerifyResetCode', [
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
            $attemptsLeft = RateLimiter::remaining($throttleKey, self::MAX_ATTEMPTS);

            if ($attemptsLeft === 0) {
                PasswordResetCodes::forget($email);

                throw ValidationException::withMessages([
                    'code' => __('auth.otp.too_many_attempts'),
                ]);
            }

            throw ValidationException::withMessages([
                'code' => __('auth.otp.invalid').' '.trans_choice('auth.otp.attempts_left', $attemptsLeft, ['count' => $attemptsLeft]),
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_VERIFIED, [
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes(self::VERIFIED_MINUTES)->getTimestamp(),
        ]);

        return redirect()->route('password.reset')->with('status', __('auth.otp.verified'));
    }
}
