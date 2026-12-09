<?php

namespace App\Http\Controllers;

use App\Support\TwoFactorAuthenticator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Lets any signed-in user turn two-factor authentication on or off from their profile.
 */
class TwoFactorSettingsController extends Controller
{
    /**
     * Start setup: create a secret the user adds to their authenticator app. It is not active until confirmed.
     */
    public function store(Request $request, TwoFactorAuthenticator $authenticator): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $request->user()->forceFill([
            'two_factor_secret' => $authenticator->generateSecret(),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return back();
    }

    /**
     * Finish setup with a code from the app, then hand out the recovery codes once.
     */
    public function confirm(Request $request, TwoFactorAuthenticator $authenticator): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:12']]);
        $user = $request->user();

        if ($user->two_factor_secret === null || ! $authenticator->verify($user, $user->two_factor_secret, $validated['code'])) {
            throw ValidationException::withMessages(['code' => __('auth.two_factor.invalid')]);
        }

        $codes = $authenticator->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $codes,
        ])->save();

        return back()
            ->with('success', __('auth.two_factor.enabled'))
            ->with('recovery_codes', $codes);
    }

    public function regenerateRecoveryCodes(Request $request, TwoFactorAuthenticator $authenticator): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $user = $request->user();

        abort_unless($user->hasTwoFactorEnabled(), 404);

        $codes = $authenticator->generateRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return back()->with('recovery_codes', $codes);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $request->user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return back()->with('success', __('auth.two_factor.disabled'));
    }
}
