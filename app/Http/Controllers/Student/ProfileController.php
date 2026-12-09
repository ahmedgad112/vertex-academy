<?php

namespace App\Http\Controllers\Student;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\UpdateStudentProfileRequest;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\JobTitle;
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
     * Display the student's profile.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user()->load('studentProfile.jobTitle');
        $profile = $user->studentProfile;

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
                'nationality' => $profile?->nationality,
                'job_title_id' => $profile?->job_title_id,
                'job_title' => $profile?->jobTitle?->label(),
                'id_document_url' => $profile?->id_document_path ? route('student.profile.document', 'id') : null,
                'certificate_url' => $profile?->certificate_path ? route('student.profile.document', 'certificate') : null,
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
            'jobTitles' => JobTitle::options(),
            'maxUploadKb' => EnrolmentDocuments::MAX_KILOBYTES,
        ]);
    }

    /**
     * Open one of the learner's own uploaded documents.
     */
    public function document(Request $request, string $document): StreamedResponse
    {
        return EnrolmentDocuments::respond($request->user()->load('studentProfile'), $document);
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

        $profile = $user->studentProfile()->firstOrNew(['user_id' => $user->id]);
        $profile->fill([
            'phone' => $validated['phone'],
            'affiliation' => $validated['affiliation'],
            'country' => $validated['country'],
            'nationality' => $validated['nationality'],
            'job_title_id' => $validated['job_title_id'],
            'certificates_note' => $validated['certificates_note'] ?? null,
        ]);

        foreach (['id_document' => 'id', 'certificate' => 'certificate'] as $field => $document) {
            if ($request->hasFile($field)) {
                $column = $document === 'id' ? 'id_document_path' : 'certificate_path';
                EnrolmentDocuments::delete($profile->{$column});
                $profile->{$column} = EnrolmentDocuments::store($request->file($field), $document);
            }
        }

        $profile->save();

        return redirect()
            ->route('student.profile.edit')
            ->with('success', __('portal.profile.saved'));
    }
}
