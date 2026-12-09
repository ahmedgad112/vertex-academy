<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InstructorRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\InstructorProfile;
use App\Models\User;
use App\Support\Countries;
use App\Support\EnrolmentDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Instructors who enrolled from the website wait here until an admin accepts or declines them.
 */
class InstructorRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $status = InstructorRequestStatus::tryFrom((string) $request->query('status')) ?? InstructorRequestStatus::Pending;

        $requests = InstructorProfile::query()
            ->with(['user:id,name,email,created_at', 'jobTitle', 'reviewer:id,name'])
            ->where('status', $status)
            ->latest()
            ->get()
            ->map(fn (InstructorProfile $profile) => [
                'id' => $profile->id,
                'user_id' => $profile->user_id,
                'name' => $profile->user?->name,
                'email' => $profile->user?->email,
                'phone' => $profile->phone,
                'id_passport' => $profile->id_passport,
                'nationality' => Countries::label($profile->nationality),
                'country' => Countries::label($profile->country),
                'job_title' => $profile->jobTitle?->label(),
                'workplace' => $profile->workplace,
                'id_document_url' => $profile->id_document_path ? route('admin.users.document', [$profile->user_id, 'id']) : null,
                'certificate_url' => $profile->certificate_path ? route('admin.users.document', [$profile->user_id, 'certificate']) : null,
                'submitted_at' => $profile->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
                'reviewed_at' => $profile->reviewed_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
                'reviewer' => $profile->reviewer?->name,
                'review_note' => $profile->review_note,
            ]);

        return Inertia::render('Admin/InstructorRequests/Index', [
            'requests' => $requests,
            'status' => $status->value,
            'counts' => collect(InstructorRequestStatus::cases())
                ->mapWithKeys(fn (InstructorRequestStatus $case) => [
                    $case->value => InstructorProfile::query()->where('status', $case)->count(),
                ]),
        ]);
    }

    public function approve(Request $request, InstructorProfile $instructorProfile): RedirectResponse
    {
        DB::transaction(function () use ($request, $instructorProfile): void {
            $instructorProfile->update([
                'status' => InstructorRequestStatus::Approved,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => null,
            ]);
            $instructorProfile->user()->update(['is_active' => true]);
        });

        return back()->with('success', __('admin.instructor_requests.flash.approved', ['name' => $instructorProfile->user?->name]));
    }

    public function reject(Request $request, InstructorProfile $instructorProfile): RedirectResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:1000']])['note'] ?? null;

        DB::transaction(function () use ($request, $instructorProfile, $note): void {
            $instructorProfile->update([
                'status' => InstructorRequestStatus::Rejected,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_note' => $note,
            ]);
            $instructorProfile->user()->update(['is_active' => false]);
        });

        return back()->with('success', __('admin.instructor_requests.flash.rejected', ['name' => $instructorProfile->user?->name]));
    }

    public function document(User $user, string $document): StreamedResponse
    {
        return EnrolmentDocuments::respond($user, $document);
    }
}
