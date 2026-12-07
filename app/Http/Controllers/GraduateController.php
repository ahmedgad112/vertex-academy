<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\GraduatesPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class GraduateController extends Controller
{
    /**
     * Public graduates directory grouped by course.
     */
    public function index(): Response
    {
        return Inertia::render('Public/Graduates/Index', [
            'courseGroups' => GraduatesPresenter::groupedByCourse(),
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]);
    }

    /**
     * Public graduate profile opened by certificate QR codes.
     * Shows name, photo, linked courses, and published certificates — never contact details.
     * Affiliation stays on admin/learner records and is not shown on this public QR page.
     * Unpublished certificates stay off this public profile for everyone, including admins.
     * Course membership still appears when a certificate is unpublished.
     * The graduate (or an admin) can download each published certificate as a PDF or image.
     */
    public function show(Request $request, string $token): Response
    {
        $student = User::query()
            ->where('certificate_token', $token)
            ->firstOrFail(['id', 'name', 'certificate_token', 'photo_path']);

        $viewer = $request->user();
        $viewerIsAdmin = $viewer?->isAdmin() ?? false;
        $viewerIsOwner = $viewer !== null && $viewer->id === $student->id;
        $canDownloadCertificates = $viewerIsAdmin || $viewerIsOwner;

        $allCertificates = Certificate::query()
            ->with(['course:id,title,slug', 'user:id,name,certificate_token', 'design'])
            ->where('user_id', $student->id)
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get();

        // Publish-gated for every viewer (including admins previewing).
        $publishedCertificates = $allCertificates
            ->filter(fn (Certificate $certificate) => $certificate->isPublished())
            ->values();

        $coursesById = [];

        $enrollments = Enrollment::query()
            ->with('course:id,title,slug')
            ->where('user_id', $student->id)
            ->unlocked()
            ->get();

        foreach ($enrollments as $enrollment) {
            if ($enrollment->course === null) {
                continue;
            }

            $coursesById[$enrollment->course_id] = [
                'title' => $enrollment->course->title,
                'slug' => $enrollment->course->slug,
                'completed_at' => $enrollment->unlocked_at?->toDateString(),
            ];
        }

        // Keep courses tied to certificates even when unpublished, without requiring re-enrollment.
        foreach ($allCertificates as $certificate) {
            if ($certificate->course === null) {
                continue;
            }

            $existing = $coursesById[$certificate->course_id] ?? null;

            $coursesById[$certificate->course_id] = [
                'title' => $certificate->course->title,
                'slug' => $certificate->course->slug,
                'completed_at' => $certificate->issued_at?->toDateString()
                    ?? $existing['completed_at']
                    ?? null,
            ];
        }

        $courses = collect($coursesById)
            ->sortBy(fn (array $course) => mb_strtolower($course['title']))
            ->values();

        return Inertia::render('Public/Graduates/Show', [
            'graduate' => [
                'name' => $student->name,
                'photo_url' => $student->photoUrl(),
            ],
            'courses' => $courses,
            'certificates' => $publishedCertificates
                ->map(fn (Certificate $certificate) => [
                    'id' => $certificate->id,
                    'serial' => $certificate->displaySerial(),
                    'course' => $certificate->course?->title,
                    'issued_at' => $certificate->issued_at?->toDateString(),
                    'published' => true,
                    'name' => $certificate->user?->name ?? $student->name,
                    'verify_url' => $certificate->verificationUrl(),
                    'design_url' => $certificate->designUrl(),
                    ...$certificate->designLayout(),
                ])
                ->values(),
            'viewerIsAdmin' => $viewerIsAdmin,
            'canDownloadCertificates' => $canDownloadCertificates,
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
        ]);
    }
}
