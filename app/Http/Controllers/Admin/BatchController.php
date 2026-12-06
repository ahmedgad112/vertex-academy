<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Courses\EnrollStudentInCourse;
use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AddStudentToBatchRequest;
use App\Http\Requests\Admin\StoreBatchRequest;
use App\Http\Requests\Admin\UpdateBatchRequest;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\SeatingNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BatchController extends Controller
{
    /**
     * Every batch with its courses, plus the courses a new batch can be linked to.
     */
    public function index(): Response
    {
        $batches = Batch::query()
            ->with(['courses:id,title'])
            ->withCount(['studentProfiles as enrolled_students_count', 'certificates'])
            ->orderBy('number')
            ->get()
            ->map(fn (Batch $batch) => $this->presentBatch($batch))
            ->all();

        return Inertia::render('Admin/Batches/Index', [
            'batches' => $batches,
            'courses' => $this->courseOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Batches/Form', [
            'batch' => null,
            'courses' => $this->courseOptions(),
        ]);
    }

    /**
     * Batch detail: courses linked to this batch, then open attendance from a course.
     */
    public function show(Batch $batch): Response
    {
        $batch->load(['courses:id,title,slug,status']);
        $batch->loadCount(['studentProfiles as enrolled_students_count', 'certificates']);

        return Inertia::render('Admin/Batches/Show', [
            'batch' => $this->presentBatch($batch),
            'courses' => $batch->courses->map(fn (Course $course) => [
                'id' => $course->id,
                'title' => $course->title,
                'slug' => $course->slug,
                'status' => $course->status instanceof \BackedEnum ? $course->status->value : (string) $course->status,
            ])->values()->all(),
        ]);
    }

    /**
     * Create the next batch and attach one or more courses.
     */
    public function store(StoreBatchRequest $request): RedirectResponse
    {
        $batch = Batch::createNext(
            $request->validated('course_ids'),
            $request->filled('name') ? trim($request->string('name')->toString()) : null,
        );

        return redirect()
            ->route('admin.batches.index')
            ->with('success', __('admin.batches.flash.created', ['name' => $batch->name]));
    }

    public function edit(Batch $batch): Response
    {
        $batch->load(['courses:id,title']);

        return Inertia::render('Admin/Batches/Form', [
            'batch' => [
                'id' => $batch->id,
                'number' => $batch->number,
                'name' => $batch->name,
                'course_ids' => $batch->courseIds(),
            ],
            'courses' => $this->courseOptions(),
        ]);
    }

    public function update(UpdateBatchRequest $request, Batch $batch): RedirectResponse
    {
        $batch->forceFill([
            'name' => trim($request->string('name')->toString()),
        ])->save();

        $batch->courses()->sync(Batch::normalizeCourseIds($request->validated('course_ids')));

        return redirect()
            ->route('admin.batches.index')
            ->with('success', __('admin.batches.flash.updated', ['name' => $batch->name]));
    }

    public function confirmDestroy(Batch $batch): Response
    {
        $batch->load(['courses:id,title']);
        $batch->loadCount(['studentProfiles as enrolled_students_count', 'certificates']);

        return Inertia::render('Admin/Batches/Delete', [
            'batch' => $this->presentBatch($batch),
        ]);
    }

    public function destroy(Batch $batch): RedirectResponse
    {
        $name = $batch->name;

        DB::transaction(function () use ($batch): void {
            $batch->courses()->detach();
            $batch->delete();
        });

        return redirect()
            ->route('admin.batches.index')
            ->with('success', __('admin.batches.flash.deleted', ['name' => $name]));
    }

    /**
     * Assign a student to this batch, enrolling them in every linked course when needed.
     */
    public function addStudent(
        AddStudentToBatchRequest $request,
        Batch $batch,
        EnrollStudentInCourse $enroll,
    ): RedirectResponse {
        $batch->loadMissing('courses');
        $student = User::query()->findOrFail($request->integer('user_id'));

        $alreadyInAll = true;

        foreach ($batch->courses as $course) {
            $alreadyUnlocked = Enrollment::query()
                ->where('user_id', $student->id)
                ->where('course_id', $course->id)
                ->unlocked()
                ->exists();

            if (! $alreadyUnlocked) {
                $alreadyInAll = false;
            }

            $enroll->handle($student, $course, confirmPayment: true, asAdmin: true);
        }

        $profile = $student->studentProfile()->updateOrCreate(
            ['user_id' => $student->id],
            ['batch_id' => $batch->id],
        );

        SeatingNumber::assignTo($profile, $batch);

        ActivityLogger::record(
            ActivityAction::BatchStudentAdded,
            'batch',
            (string) $batch->id,
            $batch->name,
            [
                'student_id' => $student->id,
                'student_name' => $student->name,
            ],
        );

        return back()->with('success', $alreadyInAll && $batch->courses->isNotEmpty()
            ? __('admin.batches.add_learner.flash.moved', ['name' => $student->name, 'batch' => $batch->name])
            : __('admin.batches.add_learner.flash.added', ['name' => $student->name, 'batch' => $batch->name]));
    }

    /**
     * @return list<array{id: int, title: string}>
     */
    protected function courseOptions(): array
    {
        return Course::query()
            ->orderBy('title')
            ->get(['id', 'title'])
            ->map(fn (Course $course) => ['id' => $course->id, 'title' => $course->title])
            ->all();
    }

    /**
     * @return array{id: int, number: int, name: string, course_ids: list<int>, courses: list<array{id: int, title: string}>, course: string|null, students: int, certificates: int, created_at: string|null}
     */
    protected function presentBatch(Batch $batch): array
    {
        $courses = $batch->relationLoaded('courses')
            ? $batch->courses
            : $batch->courses()->get(['courses.id', 'courses.title']);

        return [
            'id' => $batch->id,
            'number' => $batch->number,
            'name' => $batch->name,
            'course_ids' => $courses->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'courses' => $courses->map(fn (Course $course) => [
                'id' => $course->id,
                'title' => $course->title,
            ])->values()->all(),
            'course' => $courses->pluck('title')->filter()->implode(' · ') ?: null,
            'students' => (int) ($batch->enrolled_students_count ?? $batch->studentProfiles()->count()),
            'certificates' => (int) ($batch->certificates_count ?? $batch->certificates()->count()),
            'created_at' => $batch->created_at?->toDateString(),
        ];
    }
}
