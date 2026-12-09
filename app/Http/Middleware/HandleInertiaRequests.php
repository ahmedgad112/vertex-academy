<?php

namespace App\Http\Middleware;

use App\Enums\InstructorRequestStatus;
use App\Enums\Permission;
use App\Models\ContactMessage;
use App\Models\InstructorProfile;
use App\Models\User;
use App\Support\Impersonation;
use App\Support\Locale;
use App\Support\SitePhotos;
use App\Support\StudentProfileReminder;
use App\Support\TwoFactorAuthenticator;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'locale' => app()->getLocale(),
            'direction' => Locale::direction(),
            'locales' => Locale::options(),
            'translations' => Locale::translations(),
            'sitePhotos' => fn () => SitePhotos::resolved(),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'photo_url' => $user->photoUrl(),
                    'role' => $user->roleKey(),
                    'role_label' => $user->roleLabel(),
                    'is_active' => $user->is_active,
                    'portal' => $user->portalRouteName(),
                    'permissions' => $user->permissionValues(),
                ] : null,
            ],
            'impersonation' => function () use ($request) {
                if (! Impersonation::active($request)) {
                    return null;
                }

                $impersonator = Impersonation::impersonator($request);

                return [
                    'active' => true,
                    'impersonator_name' => $impersonator?->name,
                    'leave_url' => route('impersonation.leave'),
                ];
            },
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'recovery_codes' => fn () => $request->session()->get('recovery_codes'),
            ],
            'twoFactor' => fn () => $user ? $this->twoFactorState($user) : null,
            'pendingInstructorRequests' => fn () => $user?->hasPermission(Permission::ManageInstructorRequests)
                ? InstructorProfile::query()->where('status', InstructorRequestStatus::Pending)->count()
                : 0,
            'unreadContactMessages' => fn () => $user?->hasPermission(Permission::ManageMessages)
                ? ContactMessage::query()->whereNull('read_at')->count()
                : 0,
            'profileReminder' => fn () => StudentProfileReminder::shared($request),
        ];
    }

    /**
     * Two-factor status for the profile pages; the secret is only shared while setup is unfinished.
     *
     * @return array{enabled: bool, pending: bool, secret: ?string, otpauth_url: ?string, recovery_codes_left: int}
     */
    protected function twoFactorState(User $user): array
    {
        $pending = $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null;
        $authenticator = app(TwoFactorAuthenticator::class);

        return [
            'enabled' => $user->hasTwoFactorEnabled(),
            'pending' => $pending,
            'secret' => $pending ? $authenticator->formatSecret($user->two_factor_secret) : null,
            'otpauth_url' => $pending ? $authenticator->otpauthUrl($user, $user->two_factor_secret) : null,
            'recovery_codes_left' => count($user->two_factor_recovery_codes ?? []),
        ];
    }
}
