<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Impersonation;
use App\Support\Portal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ImpersonationController extends Controller
{
    public function store(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();

        abort_unless($admin?->isAdmin(), 403);
        abort_if(Impersonation::active($request), 403);
        abort_if($admin->is($user), 403);
        abort_unless($user->is_active, 403);

        Impersonation::start($request, $admin, $user);

        ActivityLogger::record(
            ActivityAction::ImpersonationStarted,
            'user',
            (string) $user->id,
            $user->name,
        );

        return redirect()
            ->route(Portal::homeRoute($user))
            ->with('success', __('impersonation.started', ['name' => $user->name]));
    }
}
