<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\EnrolmentEmailCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The "confirm your email" step of the enrol form: send a code, then check it.
 * Answers JSON so the long enrol form (and its files) stays as the person filled it.
 */
class EnrolmentEmailCodeController extends Controller
{
    /** Codes one email may request per 15 minutes. */
    public const MAX_SENDS = 3;

    /**
     * @throws ValidationException
     */
    public function send(Request $request): JsonResponse
    {
        $request->merge(['email' => EnrolmentEmailCodes::normalize((string) $request->input('email'))]);

        $email = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
        ])['email'];

        $throttleKey = 'enrol-code|'.$email;

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_SENDS)) {
            throw ValidationException::withMessages([
                'email' => __('auth.otp.too_many_requests', ['minutes' => (int) ceil(RateLimiter::availableIn($throttleKey) / 60)]),
            ]);
        }

        RateLimiter::hit($throttleKey, 900);

        if (! EnrolmentEmailCodes::send($email)) {
            throw ValidationException::withMessages(['email' => __('auth.enrol.code.send_failed')]);
        }

        return response()->json(['message' => __('auth.enrol.code.sent', ['email' => $email])]);
    }

    /**
     * @throws ValidationException
     */
    public function verify(Request $request): JsonResponse
    {
        $request->merge(['email' => EnrolmentEmailCodes::normalize((string) $request->input('email'))]);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'code' => ['required', 'string', 'digits:6'],
        ]);

        $result = EnrolmentEmailCodes::check($validated['email'], $validated['code']);

        if ($result['status'] === 'cancelled') {
            throw ValidationException::withMessages(['code' => __('auth.enrol.code.cancelled')]);
        }

        if ($result['status'] === 'invalid') {
            throw ValidationException::withMessages([
                'code' => __('auth.otp.invalid').' '.trans_choice('auth.otp.attempts_left', $result['attempts_left'], ['count' => $result['attempts_left']]),
            ]);
        }

        EnrolmentEmailCodes::markVerified($request->session(), $validated['email']);

        return response()->json(['message' => __('auth.enrol.code.verified'), 'email' => $validated['email']]);
    }
}
