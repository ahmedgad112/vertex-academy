<?php

namespace App\Http\Controllers\Instructor;

use App\Enums\CourseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\UpdateInstructorProfileRequest;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the instructor's profile.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Instructor/Profile/Edit', [
            'instructor' => [
                'name' => $user->name,
                'email' => $user->email,
                'joined_at' => $user->created_at?->toDateString(),
                'photo_url' => $user->photoUrl(),
            ],
            'stats' => [
                'courses' => Course::query()->taughtBy($user->id)->count(),
                'published' => Course::query()
                    ->taughtBy($user->id)
                    ->where('status', CourseStatus::Published)
                    ->count(),
            ],
        ]);
    }

    /**
     * Update the instructor's profile.
     */
    public function update(UpdateInstructorProfileRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()
            ->route('instructor.profile.edit')
            ->with('success', __('portal.profile.saved'));
    }
}
