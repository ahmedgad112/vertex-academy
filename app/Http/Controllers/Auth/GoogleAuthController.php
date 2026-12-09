<?php

namespace App\Http\Controllers\Auth;

use App\Enums\InstructorRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\EnrolmentEmailCodes;
use App\Support\GoogleOAuth;
use App\Support\LoginFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Faster sign-in for existing accounts with the Google account of the same email.
 * New people still enrol through the form, because it needs their documents.
 */
class GoogleAuthController extends Controller
{
    public const STATE_KEY = 'google_oauth_state';

    public function redirect(Request $request): RedirectResponse
    {
        abort_unless(GoogleOAuth::enabled(), 404);

        $state = Str::random(40);
        $request->session()->put(self::STATE_KEY, $state);

        return redirect()->away(GoogleOAuth::authorizeUrl($state));
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(GoogleOAuth::enabled(), 404);

        $expectedState = $request->session()->pull(self::STATE_KEY);

        if (! is_string($expectedState) || ! hash_equals($expectedState, (string) $request->query('state'))) {
            return $this->failed(__('auth.google.expired'));
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return $this->failed(__('auth.google.cancelled'));
        }

        try {
            $google = GoogleOAuth::userFromCode((string) $request->query('code'));
        } catch (RuntimeException $exception) {
            Log::warning('Google sign-in failed', ['message' => $exception->getMessage()]);

            return $this->failed(__('auth.google.failed'));
        }

        if (! $google['email_verified']) {
            return $this->failed(__('auth.google.unverified'));
        }

        $user = User::query()->where('google_id', $google['sub'])->first()
            ?? User::query()->where('email', $google['email'])->first();

        if ($user === null) {
            $request->session()->put('enrol_email', $google['email']);
            EnrolmentEmailCodes::markVerified($request->session(), $google['email']);

            return redirect()->route('register')->with('status', __('auth.google.no_account', ['email' => $google['email']]));
        }

        if (! $user->is_active) {
            return $this->failed(match ($user->instructorProfile?->status) {
                InstructorRequestStatus::Pending => __('auth.enrol.instructor_pending'),
                InstructorRequestStatus::Rejected => __('auth.enrol.instructor_rejected'),
                default => __('auth.deactivated'),
            });
        }

        if ($user->google_id === null) {
            $user->forceFill(['google_id' => $google['sub']])->save();
        }

        return LoginFlow::complete($request, $user);
    }

    protected function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('status', $message);
    }
}
