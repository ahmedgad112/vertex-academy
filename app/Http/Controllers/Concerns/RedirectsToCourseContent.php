<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The weeks, lectures and files are managed from two places that share the same controllers:
 * the instructor workspace and the admin course page. After a change the user goes back to
 * the page he came from.
 */
trait RedirectsToCourseContent
{
    protected function backToCourseContent(Request $request, int $courseId, string $flash): RedirectResponse
    {
        $route = $request->routeIs('admin.*') ? 'admin.courses.show' : 'instructor.courses.show';

        return redirect()->route($route, $courseId)->with('success', $flash);
    }
}
