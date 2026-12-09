<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\PasswordResetCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

use function Illuminate\Support\defer;

/**
 * "Forgot password": emails a 6-digit code. The answer is the same whether or not
 * the email has an account, so the form cannot be used to discover who is registered.
 */
class PasswordResetLinkController extends Controller
{
    public const SESSION_EMAIL = 'password_reset_email';

    /** Codes one email address may request per 15 minutes. */
    public const MAX_REQUESTS = 3;

    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $throttleKey = 'password-code|'.$email;

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_REQUESTS)) {
            throw ValidationException::withMessages([
                'email' => __('auth.otp.too_many_requests', ['minutes' => (int) ceil(RateLimiter::availableIn($throttleKey) / 60)]),
            ]);
        }

        RateLimiter::hit($throttleKey, 900);

        // Sent after the response, so a known email does not answer slower than an unknown one.
        defer(fn () => PasswordResetCodes::send($email));

        $request->session()->put(self::SESSION_EMAIL, $email);

        return redirect()
            ->route('password.code')
            ->with('status', __('auth.otp.sent', ['email' => $email]));
    }
}
