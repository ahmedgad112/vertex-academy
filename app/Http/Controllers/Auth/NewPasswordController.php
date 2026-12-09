<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Last "forgot password" step: the new password, open only after the emailed code was confirmed.
 */
class NewPasswordController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $user = $this->verifiedUser($request);

        if ($user === null) {
            return $this->restart($request);
        }

        return Inertia::render('Auth/ResetPassword', [
            'email' => $user->email,
            'status' => session('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->verifiedUser($request);

        if ($user === null) {
            return $this->restart($request);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($user));

        $request->session()->forget([PasswordResetCodeController::SESSION_VERIFIED, PasswordResetLinkController::SESSION_EMAIL]);

        return redirect()->route('login')->with('status', __('auth.otp.reset_done'));
    }

    /**
     * The account whose code was confirmed in this session, while that confirmation is still fresh.
     */
    private function verifiedUser(Request $request): ?User
    {
        $verified = $request->session()->get(PasswordResetCodeController::SESSION_VERIFIED);

        if (! is_array($verified) || ($verified['expires_at'] ?? 0) < now()->getTimestamp()) {
            return null;
        }

        $user = User::query()->find($verified['user_id'] ?? null);

        return $user !== null && $user->is_active ? $user : null;
    }

    private function restart(Request $request): RedirectResponse
    {
        $request->session()->forget(PasswordResetCodeController::SESSION_VERIFIED);

        return redirect()->route('password.request')->with('status', __('auth.otp.session_expired'));
    }
}
