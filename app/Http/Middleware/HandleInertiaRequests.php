<?php

namespace App\Http\Middleware;

use App\Support\Impersonation;
use App\Support\Locale;
use App\Support\StudentProfileReminder;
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
            ],
            'profileReminder' => fn () => StudentProfileReminder::shared($request),
        ];
    }
}
