<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Certificates\GenerateBatchCertificates;
use App\Actions\Certificates\GenerateCourseCertificate;
use App\Actions\Certificates\PublishCourseCertificates;
use App\Actions\Certificates\SetCourseCertificateGraduatesVisibility;
use App\Actions\Certificates\SetCourseCertificateSerial;
use App\Actions\Certificates\UnpublishCourseCertificates;
use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GenerateCertificatesRequest;
use App\Http\Requests\Admin\GenerateCourseCertificateRequest;
use App\Http\Requests\Admin\PublishCertificatesRequest;
use App\Http\Requests\Admin\SetCourseCertificateSerialRequest;
use App\Http\Requests\Admin\StoreCertificateDesignRequest;
use App\Http\Requests\Admin\UnpublishCertificatesRequest;
use App\Http\Requests\Admin\UpdateCertificateGraduatesVisibilityRequest;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\CertificateDesign;
use App\Models\Course;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Inertia\Inertia;
use Inertia\Response;

class CertificateController extends Controller
{
    public function index(Request $request, GenerateBatchCertificates $generator): Response
    {
        $batchId = $request->integer('batch');

        $batch = $batchId > 0 ? Batch::query()->find($batchId) : null;
        $certificates = $batch ? $generator->forBatch($batch) : new Collection;

        return Inertia::render('Admin/Certificates/Index', [
            'batches' => $this->batchOptions(),
            'courses' => $this->courseOptions(),
            'designs' => $this->designOptions(),
            'maxDesignSize' => Number::fileSize(StoreCertificateDesignRequest::MAX_KILOBYTES * 1024),
            'selectedBatchId' => $batch?->id,
            'selectedDesignId' => $certificates->pluck('certificate_design_id')->filter()->first(),
            'certificates' => $this->present($certificates),
        ]);
    }

    /**
     * Issue the certificates of a batch, printed on the chosen design when one is given.
     */
    public function generate(GenerateCertificatesRequest $request, GenerateBatchCertificates $generator): RedirectResponse
    {
        $batch = Batch::query()->findOrFail($request->integer('batch_id'));
        $design = $request->filled('design_id') ? CertificateDesign::query()->findOrFail($request->integer('design_id')) : null;

        $generator->handle($batch, $design);

        ActivityLogger::record(
            ActivityAction::CertificatesGenerated,
            'batch',
            (string) $batch->id,
            $batch->name,
        );

        return redirect()->route('admin.certificates.index', ['batch' => $batch->id]);
    }

    /**
     * Issue the certificates of every batch that belongs to the course.
     */
    public function generateForCourse(Request $request, Course $course, GenerateBatchCertificates $generator): RedirectResponse
    {
        $batches = $course->batches()->orderBy('number')->get();

        if ($batches->isEmpty()) {
            return back()->withErrors(['certificates' => 'This course has no batch yet.']);
        }

        $batches->each(fn (Batch $batch) => $generator->handle($batch));

        ActivityLogger::record(
            ActivityAction::CertificatesGenerated,
            'course',
            (string) $course->id,
            $course->title,
        );

        return redirect()
            ->route('admin.courses.show', $course)
            ->with('success', __('admin.certificates.flash.generated'));
    }

    /**
     * Issue a certificate for one enrolled learner on this course.
     */
    public function generateForCourseLearner(
        GenerateCourseCertificateRequest $request,
        Course $course,
        GenerateCourseCertificate $generator,
    ): RedirectResponse {
        $user = User::query()->findOrFail($request->integer('user_id'));

        $certificate = $generator->handle($course, $user);

        ActivityLogger::record(
            ActivityAction::CertificatesGenerated,
            'course',
            (string) $course->id,
            $course->title,
            [
                'user_id' => $user->id,
                'certificate_id' => $certificate->id,
            ],
        );

        return redirect()
            ->route('admin.courses.show', $course)
            ->with('success', __('admin.certificates.flash.generated_one', [
                'name' => $user->name,
            ]));
    }

    /**
     * Set the certificate serial for one enrolled learner on this course.
     */
    public function setSerialForCourseLearner(
        SetCourseCertificateSerialRequest $request,
        Course $course,
        SetCourseCertificateSerial $serials,
    ): RedirectResponse {
        $user = User::query()->findOrFail($request->integer('user_id'));
        $serial = (string) $request->validated('serial');

        $certificate = $serials->handle($course, $user, $serial);

        ActivityLogger::record(
            ActivityAction::CertificateSerialUpdated,
            'course',
            (string) $course->id,
            $course->title,
            [
                'user_id' => $user->id,
                'certificate_id' => $certificate->id,
                'serial' => $certificate->serial,
            ],
        );

        return redirect()
            ->route('admin.courses.show', $course)
            ->with('success', __('admin.certificates.flash.serial_saved', [
                'name' => $user->name,
                'serial' => $certificate->serial,
            ]));
    }

    /**
     * Publish selected course certificates so those students can view and download them.
     */
    public function publishForCourse(
        PublishCertificatesRequest $request,
        Course $course,
        PublishCourseCertificates $publisher,
    ): RedirectResponse {
        $published = $publisher->handle($course, $request->validated('user_ids'));

        ActivityLogger::record(
            ActivityAction::CertificatesPublished,
            'course',
            (string) $course->id,
            $course->title,
            [
                'count' => $published->count(),
                'user_ids' => $request->validated('user_ids'),
            ],
        );

        return redirect()
            ->route('admin.courses.show', $course)
            ->with('success', __('admin.certificates.flash.published', [
                'count' => $published->count(),
            ]));
    }

    /**
     * Unpublish selected course certificates so they are hidden from students again.
     */
    public function unpublishForCourse(
        UnpublishCertificatesRequest $request,
        Course $course,
        UnpublishCourseCertificates $unpublisher,
    ): RedirectResponse {
        $unpublished = $unpublisher->handle($course, $request->validated('user_ids'));

        ActivityLogger::record(
            ActivityAction::CertificatesUnpublished,
            'course',
            (string) $course->id,
            $course->title,
            [
                'count' => $unpublished->count(),
                'user_ids' => $request->validated('user_ids'),
            ],
        );

        return redirect()
            ->route('admin.courses.show', $course)
            ->with('success', __('admin.certificates.flash.unpublished', [
                'count' => $unpublished->count(),
            ]));
    }

    /**
     * Choose which course learners appear on the public graduates directory and profiles.
     */
    public function updateGraduatesVisibilityForCourse(
        UpdateCertificateGraduatesVisibilityRequest $request,
        Course $course,
        SetCourseCertificateGraduatesVisibility $visibility,
    ): RedirectResponse {
        $updated = $visibility->handle(
            $course,
            $request->validated('user_ids'),
            $request->boolean('show_on_graduates'),
        );

        ActivityLogger::record(
            ActivityAction::CertificateGraduatesVisibilityUpdated,
            'course',
            (string) $course->id,
            $course->title,
            [
                'count' => $updated->count(),
                'show_on_graduates' => $request->boolean('show_on_graduates'),
                'user_ids' => $request->validated('user_ids'),
            ],
        );

        return redirect()
            ->route('admin.courses.show', $course)
            ->with('success', $request->boolean('show_on_graduates')
                ? __('admin.certificates.flash.graduates_shown', ['count' => $updated->count()])
                : __('admin.certificates.flash.graduates_hidden', ['count' => $updated->count()]));
    }

    public function print(Request $request, GenerateBatchCertificates $generator): Response|RedirectResponse
    {
        $batch = Batch::query()->findOrFail($request->integer('batch'));

        $certificates = $generator->forBatch($batch);

        if ($certificates->isEmpty()) {
            return redirect()->route('admin.certificates.index', ['batch' => $batch->id]);
        }

        return Inertia::render('Admin/Certificates/Print', [
            'certificates' => $this->present($certificates),
        ]);
    }

    /**
     * The courses that have at least one batch, for the course step of the generate form.
     *
     * @return list<array{id: int, title: string}>
     */
    protected function courseOptions(): array
    {
        return Course::query()
            ->whereHas('batches')
            ->orderBy('title')
            ->get(['id', 'title'])
            ->map(fn (Course $course) => ['id' => $course->id, 'title' => $course->title])
            ->all();
    }

    /**
     * The uploaded certificate designs (Creatifex), newest first.
     *
     * @return list<array{id: int, name: string, original_name: string, size_label: string, url: string, uploaded_at: string}>
     */
    protected function designOptions(): array
    {
        return CertificateDesign::query()
            ->latest('id')
            ->get()
            ->map(fn (CertificateDesign $design) => [
                'id' => $design->id,
                'name' => $design->name,
                'original_name' => $design->original_name,
                'size_label' => $design->sizeLabel(),
                'url' => $design->url(),
                'uploaded_at' => $design->created_at->format('Y-m-d'),
            ])
            ->all();
    }

    /**
     * @return list<array{id: int, number: int, name: string, course_ids: list<int>, students: int, certificates: int}>
     */
    protected function batchOptions(): array
    {
        return Batch::query()
            ->with(['courses:id'])
            ->withCount(['studentProfiles as students_count'])
            ->orderBy('number')
            ->get()
            ->map(fn (Batch $batch) => [
                'id' => $batch->id,
                'number' => $batch->number,
                'name' => $batch->name,
                'course_ids' => $batch->courseIds(),
                'students' => $batch->students_count,
                'certificates' => Certificate::query()->where('batch_id', $batch->id)->count(),
            ])
            ->all();
    }

    /**
     * Only the student name, the serial number and the course title are put on a certificate.
     * The names are read from the records on every request, so later edits show up right away.
     *
     * @param  Collection<int, Certificate>  $certificates
     * @return list<array<string, mixed>>
     */
    protected function present(Collection $certificates): array
    {
        return $certificates
            ->map(fn (Certificate $certificate) => [
                'id' => $certificate->id,
                'name' => $certificate->user->name,
                'serial' => $certificate->displaySerial(),
                'course' => $certificate->course?->title,
                'verify_url' => $certificate->verificationUrl(),
                'design_url' => $certificate->designUrl(),
                ...$certificate->designLayout(),
            ])
            ->values()
            ->all();
    }
}
