<?php

namespace App\Http\Controllers\Instructor;

use App\Enums\CourseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\UpdateInstructorProfileRequest;
use App\Models\Course;
use App\Support\Countries;
use App\Support\EnrolmentDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    /**
     * Display the instructor's profile.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user()->load('instructorProfile.jobTitle');
        $profile = $user->instructorProfile;

        return Inertia::render('Instructor/Profile/Edit', [
            'details' => $profile ? [
                'id_passport' => $profile->id_passport,
                'phone' => $profile->phone,
                'nationality' => Countries::label($profile->nationality),
                'country' => Countries::label($profile->country),
                'job_title' => $profile->jobTitle?->label(),
                'workplace' => $profile->workplace,
                'id_document_url' => $profile->id_document_path ? route('instructor.profile.document', 'id') : null,
                'certificate_url' => $profile->certificate_path ? route('instructor.profile.document', 'certificate') : null,
            ] : null,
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
     * Open one of the instructor's own enrol documents.
     */
    public function document(Request $request, string $document): StreamedResponse
    {
        return EnrolmentDocuments::respond($request->user()->load('instructorProfile'), $document);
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
