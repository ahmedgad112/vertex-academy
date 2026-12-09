<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Courses\EnrollStudentInCourse;
use App\Actions\Courses\RemoveStudentFromCourse;
use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Enums\Permission;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EnrollStudentRequest;
use App\Http\Requests\Admin\StoreCourseRequest;
use App\Http\Requests\Admin\UpdateCourseRequest;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseWeek;
use App\Models\Enrollment;
use App\Models\Program;
use App\Models\School;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\CourseContentPresenter;
use App\Support\CourseCoverProcessor;
use App\Support\CoursePresenter;
use App\Support\SeatingNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Course::class);

        $type = $request->string('type')->toString();

        $courses = Course::query()
            ->with('instructor')
            ->withCount('enrollments')
            ->when(
                $type !== '' && CourseType::tryFrom($type),
                fn ($query) => $query->where('type', $type),
            )
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Course $course) => CoursePresenter::toArray($course));

        return Inertia::render('Admin/Courses/Index', [
            'courses' => $courses,
            'filters' => ['type' => $type !== '' ? $type : null],
            'types' => $this->typeOptions(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Course::class);

        return Inertia::render('Admin/Courses/Form', [
            'course' => null,
            'types' => $this->typeOptions(),
            'statuses' => $this->statusOptions(),
            'programs' => $this->programOptions(),
            'instructors' => User::query()
                ->whereIn('role', [UserRole::Instructor, UserRole::Admin])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'role']),
        ]);
    }

    public function store(StoreCourseRequest $request, CourseCoverProcessor $covers): RedirectResponse
    {
        $validated = $request->validated();

        $course = Course::create($this->payload($validated, $request->user()->id));
        $course->assignInstructors($this->instructorIds($validated, $course->instructor_id));

        if ($request->hasFile('cover')) {
            ActivityLogger::withoutAuditing(function () use ($course, $covers, $request): void {
                $course->update([
                    'thumbnail_path' => $covers->store($request->file('cover'), $course->id),
                ]);
            });
        }

        return redirect()
            ->route('admin.courses.index')
            ->with('success', __('admin.courses.flash.created'));
    }

    /**
     * Course details with the students enrolled in it and their certificates.
     */
    public function show(Request $request, Course $course): Response
    {
        Gate::authorize('update', $course);

        $course->load(['instructor', 'weeks.owner', 'weeks.lectures.materials']);

        $courseCertificates = Certificate::query()
            ->with([
                'user:id,name,email,certificate_token',
                'batch:id,name,number',
                'course:id,title',
                'design',
            ])
            ->where('course_id', $course->id)
            ->orderBy('batch_id')
            ->orderBy('id')
            ->get();

        $certificatesByUser = $courseCertificates->keyBy('user_id');

        $students = Enrollment::query()
            ->with('user.studentProfile.batch')
            ->where('course_id', $course->id)
            ->get()
            ->sortBy(fn (Enrollment $enrollment) => mb_strtolower($enrollment->user->name))
            ->values()
            ->map(function (Enrollment $enrollment) use ($certificatesByUser) {
                $certificate = $certificatesByUser->get($enrollment->user_id);

                return [
                    'id' => $enrollment->user->id,
                    'name' => $enrollment->user->name,
                    'email' => $enrollment->user->email,
                    'id_passport' => $enrollment->user->studentProfile?->id_passport,
                    'batch' => $enrollment->user->studentProfile?->batch?->name,
                    'status_label' => $enrollment->status->label(),
                    'certificate_serial' => $certificate?->serial,
                    'certificate_published' => $certificate?->isPublished() ?? false,
                ];
            });

        $batches = $course->batches()
            ->withCount('studentProfiles')
            ->orderBy('number')
            ->get()
            ->map(fn (Batch $batch) => [
                'id' => $batch->id,
                'name' => $batch->name,
                'students' => $batch->student_profiles_count,
                'certificates' => Certificate::query()->where('batch_id', $batch->id)->count(),
                'published_certificates' => Certificate::query()
                    ->where('batch_id', $batch->id)
                    ->published()
                    ->count(),
            ]);

        $unlockedStudentIds = Enrollment::query()
            ->where('course_id', $course->id)
            ->unlocked()
            ->pluck('user_id');

        $availableStudents = User::query()
            ->where('role', UserRole::Learner)
            ->where('is_active', true)
            ->whereNotIn('id', $unlockedStudentIds)
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $student) => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
            ]);

        return Inertia::render('Admin/Courses/Show', [
            'course' => CoursePresenter::toArray($course),
            'students' => $students,
            'availableStudents' => $availableStudents,
            'batches' => $batches,
            'courseCertificates' => $courseCertificates->map(fn (Certificate $certificate) => [
                'id' => $certificate->id,
                'user_id' => $certificate->user_id,
                'name' => $certificate->user?->name,
                'email' => $certificate->user?->email,
                'batch' => $certificate->batch?->name,
                'serial' => $certificate->displaySerial(),
                'course' => $certificate->course?->title ?? $course->title,
                'verify_url' => $certificate->verificationUrl(),
                'design_url' => $certificate->designUrl(),
                'published' => $certificate->isPublished(),
                'published_at' => $certificate->published_at?->toDateString(),
                'show_on_graduates' => (bool) $certificate->show_on_graduates,
                ...$certificate->designLayout(),
            ])->values(),
            'weeks' => $course->weeks->map(fn (CourseWeek $week) => CourseContentPresenter::week($week))->values(),
            'maxUpload' => CourseContentPresenter::maxUploadLabel(),
            'can' => [
                'generateCertificates' => $request->user()->hasPermission(Permission::ManageCertificates),
            ],
        ]);
    }

    public function enroll(
        EnrollStudentRequest $request,
        Course $course,
        EnrollStudentInCourse $enroll,
    ): RedirectResponse {
        Gate::authorize('update', $course);

        $student = User::query()->findOrFail($request->integer('user_id'));

        $alreadyUnlocked = Enrollment::query()
            ->where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->unlocked()
            ->exists();

        $enroll->handle($student, $course, confirmPayment: true, asAdmin: true);

        $batchId = $request->validated('batch_id');

        if ($batchId !== null) {
            $batch = Batch::query()->findOrFail($batchId);
            $profile = $student->studentProfile()->updateOrCreate(
                ['user_id' => $student->id],
                ['batch_id' => $batch->id],
            );
            SeatingNumber::assignTo($profile, $batch);
        }

        return back()->with('success', $alreadyUnlocked
            ? __('admin.courses.enroll.flash.already', ['name' => $student->name])
            : __('admin.courses.enroll.flash.enrolled', ['name' => $student->name]));
    }

    public function unenroll(
        Course $course,
        User $user,
        RemoveStudentFromCourse $remove,
    ): RedirectResponse {
        Gate::authorize('update', $course);

        $remove->handle($course, $user);

        return back()->with('success', __('admin.courses.unenroll.flash', [
            'name' => $user->name,
        ]));
    }

    public function edit(Course $course): Response
    {
        Gate::authorize('update', $course);

        return Inertia::render('Admin/Courses/Form', [
            'course' => [
                ...CoursePresenter::toArray($course->load('instructor')),
                'price' => $course->price_cents / 100,
                'instructor_id' => $course->instructor_id,
                'program_id' => $course->program_id,
                'instructor_ids' => $course->instructors()
                    ->pluck('users.id')
                    ->sortBy(fn (int $id) => $id === $course->instructor_id ? 0 : 1)
                    ->values(),
            ],
            'types' => $this->typeOptions(),
            'statuses' => $this->statusOptions(),
            'programs' => $this->programOptions(),
            'instructors' => User::query()
                ->whereIn('role', [UserRole::Instructor, UserRole::Admin])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'role']),
        ]);
    }

    public function update(UpdateCourseRequest $request, Course $course, CourseCoverProcessor $covers): RedirectResponse
    {
        $validated = $request->validated();

        $course->update($this->payload($validated, $course->instructor_id));
        $course->assignInstructors($this->instructorIds($validated, $course->instructor_id));

        ActivityLogger::withoutAuditing(function () use ($course, $covers, $request): void {
            if ($request->boolean('remove_cover') && ! $request->hasFile('cover')) {
                $covers->delete($course->thumbnail_path);
                $course->update(['thumbnail_path' => null]);
            }

            if ($request->hasFile('cover')) {
                $course->update([
                    'thumbnail_path' => $covers->store($request->file('cover'), $course->id, $course->thumbnail_path),
                ]);
            }
        });

        return redirect()
            ->route('admin.courses.index')
            ->with('success', __('admin.courses.flash.updated'));
    }

    public function destroy(Course $course, CourseCoverProcessor $covers): RedirectResponse
    {
        Gate::authorize('delete', $course);

        $covers->delete($course->thumbnail_path);
        $course->purgeContentFiles();
        $course->delete();

        return redirect()
            ->route('admin.courses.index')
            ->with('success', __('admin.courses.flash.deleted'));
    }

    /**
     * The first id is the lead instructor of the course.
     *
     * @param  array<string, mixed>  $validated
     * @return list<int>
     */
    protected function instructorIds(array $validated, int $fallbackInstructorId): array
    {
        $ids = array_map('intval', $validated['instructor_ids'] ?? []);

        return $ids !== [] ? $ids : [$fallbackInstructorId];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function payload(array $validated, int $fallbackInstructorId): array
    {
        $type = CourseType::from($validated['type']);
        $status = CourseStatus::from($validated['status']);
        $price = (float) ($validated['price'] ?? 0);

        return [
            'instructor_id' => $validated['instructor_id'] ?? $fallbackInstructorId,
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? null,
            'description' => $validated['description'] ?? null,
            'type' => $type,
            'status' => $status,
            'price_cents' => $type === CourseType::Free ? 0 : (int) round($price * 100),
            'currency' => strtoupper($validated['currency']),
            'duration_hours' => $validated['duration_hours'] ?? null,
            'capacity' => $validated['capacity'] ?? null,
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'level' => $validated['level'] ?? null,
            'program_id' => $validated['program_id'] ?? null,
            'published_at' => $status === CourseStatus::Published ? now() : null,
        ];
    }

    /**
     * Specialties (programs) grouped by their school, for the course form.
     *
     * @return list<array{school: string|null, programs: list<array{id: int, title: string|null}>}>
     */
    protected function programOptions(): array
    {
        $locale = app()->getLocale();

        $option = fn (Program $program) => [
            'id' => $program->id,
            'title' => $program->localized('name', $locale),
        ];

        $groups = School::query()
            ->ordered()
            ->with('programs')
            ->get()
            ->filter(fn (School $school) => $school->programs->isNotEmpty())
            ->map(fn (School $school) => [
                'school' => $school->localized('name', $locale),
                'programs' => $school->programs->map($option)->values()->all(),
            ])
            ->values();

        $withoutSchool = Program::query()->whereNull('school_id')->ordered()->get();

        if ($withoutSchool->isNotEmpty()) {
            $groups->push([
                'school' => null,
                'programs' => $withoutSchool->map($option)->values()->all(),
            ]);
        }

        return $groups->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    protected function typeOptions(): array
    {
        return collect(CourseType::cases())->map(fn (CourseType $type) => [
            'value' => $type->value,
            'label' => $type->label(),
        ])->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    protected function statusOptions(): array
    {
        return collect(CourseStatus::cases())->map(fn (CourseStatus $status) => [
            'value' => $status->value,
            'label' => $status->label(),
        ])->all();
    }
}
