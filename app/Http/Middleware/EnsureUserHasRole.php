<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Support\Portal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->is_active) {
            abort(403);
        }

        $allowed = collect($roles);

        if (! $allowed->contains($user->role) && ! $this->matchesPortalAccess($user, $allowed->all())) {
            return redirect()->route(Portal::homeRoute($user));
        }

        return $next($request);
    }

    /**
     * Custom roles can still enter a portal when they have its access permission.
     *
     * @param  list<string>  $allowed
     */
    private function matchesPortalAccess($user, array $allowed): bool
    {
        return (in_array('admin', $allowed, true) && $user->hasPermission(Permission::AccessAdminPortal))
            || (in_array('instructor', $allowed, true) && $user->hasPermission(Permission::AccessInstructorPortal))
            || (in_array('learner', $allowed, true) && $user->hasPermission(Permission::AccessStudentPortal))
            || (in_array('student', $allowed, true) && $user->hasPermission(Permission::AccessStudentPortal));
    }
}
