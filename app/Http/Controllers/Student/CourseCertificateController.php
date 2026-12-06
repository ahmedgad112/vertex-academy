<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CourseCertificateController extends Controller
{
    /**
     * The student's own certificate for the course, shown with the certificate template.
     */
    public function show(Request $request, Course $course): Response
    {
        $certificate = $this->ownCertificate($request, $course);

        return Inertia::render('Student/Certificate/Show', [
            'course' => [
                'title' => $course->title,
                'slug' => $course->slug,
            ],
            'certificate' => $this->present($certificate),
            'pdfUrl' => route('student.courses.certificate.pdf', $course),
        ]);
    }

    /**
     * A bare print view of the certificate; the browser saves it as a PDF.
     */
    public function pdf(Request $request, Course $course): Response
    {
        $certificate = $this->ownCertificate($request, $course);

        return Inertia::render('Student/Certificate/Print', [
            'certificates' => [$this->present($certificate)],
        ]);
    }

    /**
     * A student can only ever reach a certificate that was issued to him.
     */
    protected function ownCertificate(Request $request, Course $course): Certificate
    {
        return Certificate::query()
            ->published()
            ->with(['user:id,name,certificate_token', 'course:id,title', 'design'])
            ->where('user_id', $request->user()->id)
            ->where('course_id', $course->id)
            ->latest('id')
            ->firstOrFail();
    }

    /**
     * Only the student name and the serial number are put on a certificate.
     *
     * @return array<string, mixed>
     */
    protected function present(Certificate $certificate): array
    {
        return [
            'id' => $certificate->id,
            'name' => $certificate->user->name,
            'serial' => $certificate->displaySerial(),
            'course' => $certificate->course?->title,
            'verify_url' => $certificate->verificationUrl(),
            'design_url' => $certificate->designUrl(),
            ...$certificate->designLayout(),
        ];
    }
}
