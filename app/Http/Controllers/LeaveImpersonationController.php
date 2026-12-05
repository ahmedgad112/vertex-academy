<?php

namespace App\Http\Controllers;

use App\Support\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LeaveImpersonationController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(Impersonation::active($request), 403);

        $admin = Impersonation::stop($request);

        abort_unless($admin?->isAdmin(), 403);

        return redirect()
            ->route('admin.users.index')
            ->with('success', __('impersonation.stopped'));
    }
}
