<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Support\StudentProfileReminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileReminderController extends Controller
{
    /**
     * Soft-dismiss the incomplete-profile reminder for this login session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        StudentProfileReminder::dismiss($request);

        return back();
    }
}
