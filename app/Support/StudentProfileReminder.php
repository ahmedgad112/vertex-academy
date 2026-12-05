<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

class StudentProfileReminder
{
    public const SESSION_DISMISSED = 'student_profile_reminder_dismissed';

    /**
     * @return list<string>
     */
    public static function missingFields(User $user): array
    {
        if (! $user->isStudent()) {
            return [];
        }

        $user->loadMissing('studentProfile');

        $missing = [];

        if (! filled($user->photo_path)) {
            $missing[] = 'photo';
        }

        if (! filled($user->studentProfile?->affiliation)) {
            $missing[] = 'affiliation';
        }

        if (! filled($user->studentProfile?->id_passport)) {
            $missing[] = 'id_passport';
        }

        return $missing;
    }

    public static function shouldShow(Request $request, User $user): bool
    {
        if (! $user->isStudent()) {
            return false;
        }

        if ($request->session()->get(self::SESSION_DISMISSED) === true) {
            return false;
        }

        return self::missingFields($user) !== [];
    }

    /**
     * @return array{show: bool, missing: list<string>, profile_url: string}|null
     */
    public static function shared(Request $request): ?array
    {
        $user = $request->user();

        if ($user === null || ! $user->isStudent()) {
            return null;
        }

        $missing = self::missingFields($user);

        if ($missing === [] || ! self::shouldShow($request, $user)) {
            return null;
        }

        return [
            'show' => true,
            'missing' => $missing,
            'profile_url' => route('student.profile.edit'),
        ];
    }

    public static function dismiss(Request $request): void
    {
        $request->session()->put(self::SESSION_DISMISSED, true);
    }

    public static function resetForLogin(Request $request): void
    {
        $request->session()->forget(self::SESSION_DISMISSED);
    }
}
