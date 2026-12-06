<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PortalLoginRequest;
use App\Support\Portal;
use App\Support\StudentProfileReminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the portal chooser (student / instructor).
     */
    public function chooser(): Response
    {
        return Inertia::render('Auth/PortalChooser', [
            'status' => session('status'),
            'canRegister' => Route::has('register'),
        ]);
    }

    /**
     * Display the login view of a single portal.
     */
    public function create(string $portal): Response
    {
        $role = match ($portal) {
            'student', 'learner' => UserRole::Learner,
            default => UserRole::from($portal),
        };

        return Inertia::render('Auth/Login', [
            // Keep the public portal slug as "student" for existing login URLs.
            'portal' => $portal === 'learner' ? 'student' : $portal,
            'canResetPassword' => Route::has('password.request'),
            'canRegister' => $role === UserRole::Learner && Route::has('register'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request for a portal.
     */
    public function store(PortalLoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        StudentProfileReminder::resetForLogin($request);

        return redirect()->intended(
            route(Portal::homeRoute($request->user()), absolute: false),
        );
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
