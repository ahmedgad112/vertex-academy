<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CertificateController extends Controller
{
    /**
     * All published certificates for the signed-in student, across every course.
     */
    public function index(Request $request): Response
    {
        $certificates = Certificate::query()
            ->published()
            ->with(['user:id,name,certificate_token', 'course:id,title,slug', 'design'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Certificate $certificate) => $certificate->course !== null)
            ->map(fn (Certificate $certificate) => [
                'id' => $certificate->id,
                'name' => $certificate->user->name,
                'serial' => $certificate->displaySerial(),
                'course' => $certificate->course->title,
                'course_slug' => $certificate->course->slug,
                'issued_at' => $certificate->issued_at?->toDateString(),
                'view_url' => route('student.courses.certificate', $certificate->course),
                'pdf_url' => route('student.courses.certificate.pdf', $certificate->course),
                'verify_url' => $certificate->verificationUrl(),
                'design_url' => $certificate->designUrl(),
                ...$certificate->designLayout(),
            ])
            ->values();

        return Inertia::render('Student/Certificate/Index', [
            'certificates' => $certificates,
        ]);
    }
}
