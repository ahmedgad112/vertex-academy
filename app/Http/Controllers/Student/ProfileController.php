<?php

namespace App\Http\Controllers\Student;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\UpdateStudentProfileRequest;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Support\Countries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the student's profile.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user()->load('studentProfile');

        $certificates = Certificate::query()
            ->published()
            ->with('course:id,title,slug')
            ->where('user_id', $user->id)
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Certificate $certificate) => $certificate->course !== null)
            ->map(fn (Certificate $certificate) => [
                'id' => $certificate->id,
                'serial' => $certificate->serial,
                'course' => $certificate->course->title,
                'issued_at' => $certificate->issued_at?->toDateString(),
                'view_url' => route('student.courses.certificate', $certificate->course),
                'pdf_url' => route('student.courses.certificate.pdf', $certificate->course),
            ])
            ->values();

        return Inertia::render('Student/Profile/Edit', [
            'student' => [
                'name' => $user->name,
                'email' => $user->email,
                'joined_at' => $user->created_at?->toDateString(),
                'id_passport' => $user->studentProfile?->id_passport,
                'phone' => $user->studentProfile?->phone,
                'affiliation' => $user->studentProfile?->affiliation,
                'country' => $user->studentProfile?->country,
                'certificates_note' => $user->studentProfile?->certificates_note,
                'photo_url' => $user->photoUrl(),
            ],
            'certificates' => $certificates,
            'stats' => [
                'library' => Enrollment::query()->where('user_id', $user->id)->unlocked()->count(),
                'completed' => Enrollment::query()
                    ->where('user_id', $user->id)
                    ->where('status', EnrollmentStatus::Completed)
                    ->count(),
            ],
            'countries' => Countries::options(),
        ]);
    }

    /**
     * Update the student's profile.
     */
    public function update(UpdateStudentProfileRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $user->studentProfile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'phone' => $validated['phone'],
                'affiliation' => $validated['affiliation'],
                'country' => $validated['country'],
                'certificates_note' => $validated['certificates_note'] ?? null,
            ],
        );

        return redirect()
            ->route('student.profile.edit')
            ->with('success', __('portal.profile.saved'));
    }
}
