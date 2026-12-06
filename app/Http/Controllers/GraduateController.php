<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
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
     * Shows name, affiliation, photo, completed courses, and certificates — never contact details.
     * Guests and students only see published certificates; admins also see unpublished drafts.
     * The graduate (or an admin) can download each certificate as a PDF or image.
     */
    public function show(Request $request, string $token): Response
    {
        $student = User::query()
            ->where('certificate_token', $token)
            ->with('studentProfile:id,user_id,affiliation')
            ->firstOrFail(['id', 'name', 'certificate_token', 'photo_path']);

        $viewer = $request->user();
        $viewerIsAdmin = $viewer?->isAdmin() ?? false;
        $canDownloadCertificates = $viewer !== null && ($viewerIsAdmin || $viewer->id === $student->id);

        $certificates = Certificate::query()
            ->with(['course:id,title,slug', 'user:id,name,certificate_token', 'design'])
            ->where('user_id', $student->id)
            ->when(! $viewerIsAdmin, fn ($query) => $query->published())
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get();

        $courses = $certificates
            ->filter(fn (Certificate $certificate) => $certificate->isPublished() && $certificate->course !== null)
            ->unique('course_id')
            ->values()
            ->map(fn (Certificate $certificate) => [
                'title' => $certificate->course->title,
                'slug' => $certificate->course->slug,
                'completed_at' => $certificate->issued_at?->toDateString(),
            ]);

        return Inertia::render('Public/Graduates/Show', [
            'graduate' => [
                'name' => $student->name,
                'affiliation' => $student->studentProfile?->affiliation,
                'photo_url' => $student->photoUrl(),
            ],
            'courses' => $courses,
            'certificates' => $certificates
                ->map(fn (Certificate $certificate) => [
                    'id' => $certificate->id,
                    'serial' => $certificate->displaySerial(),
                    'course' => $certificate->course?->title,
                    'issued_at' => $certificate->issued_at?->toDateString(),
                    'published' => $certificate->isPublished(),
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
