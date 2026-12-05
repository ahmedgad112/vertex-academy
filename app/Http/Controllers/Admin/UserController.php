<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Role;
use App\Models\User;
use App\Support\Impersonation;
use App\Support\RolePermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $role = $request->string('role')->toString();
        $search = $request->string('search')->toString();

        $users = User::query()
            ->with(['studentProfile.batch', 'roleDefinition'])
            ->withCount('enrollments')
            ->when(
                $role !== '',
                fn ($query) => $query->where('role', $role),
            )
            ->when(
                $search !== '',
                fn ($query) => $query->where(function ($inner) use ($search) {
                    $needle = '%'.$search.'%';
                    $idNeedle = '%'.mb_strtoupper($search).'%';

                    $inner->where('name', 'like', $needle)
                        ->orWhere('email', 'like', $needle)
                        ->orWhereHas(
                            'studentProfile',
                            fn ($profile) => $profile->where('id_passport', 'like', $idNeedle),
                        );
                }),
            )
            ->latest()
            ->paginate(50)
            ->withQueryString()
            ->through(fn (User $user) => $this->transform($user));

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => [
                'role' => $role !== '' ? $role : null,
                'search' => $search !== '' ? $search : null,
            ],
            'roles' => $this->roleOptions(),
            'can' => [
                'create' => $request->user()->can('create', User::class),
                'impersonate' => $request->user()->isAdmin() && ! Impersonation::active($request),
            ],
        ]);
    }

    public function applicants(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        $courses = Course::query()
            ->whereHas('enrollments', function ($query) use ($status) {
                if ($status !== '') {
                    $query->where('status', $status);
                }
            })
            ->when(
                $search !== '',
                fn ($query) => $query->where('title', 'like', "%{$search}%"),
            )
            ->with([
                'batches' => fn ($query) => $query->withCount('studentProfiles')->orderBy('number'),
            ])
            ->withCount([
                'enrollments as applicants_count' => function ($query) use ($status) {
                    if ($status !== '') {
                        $query->where('status', $status);
                    }
                },
                'enrollments as pending_count' => fn ($query) => $query->where('status', EnrollmentStatus::PendingPayment),
                'enrollments as active_count' => fn ($query) => $query->where('status', EnrollmentStatus::Active),
                'enrollments as completed_count' => fn ($query) => $query->where('status', EnrollmentStatus::Completed),
            ])
            ->withMax('enrollments as latest_applied_at', 'created_at')
            ->orderByDesc('latest_applied_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Course $course) => [
                'id' => $course->id,
                'title' => $course->title,
                'status' => $course->status->value,
                'status_label' => $course->status->label(),
                'applicants_count' => (int) $course->applicants_count,
                'pending_count' => (int) $course->pending_count,
                'active_count' => (int) $course->active_count,
                'completed_count' => (int) $course->completed_count,
                'latest_applied_at' => $course->latest_applied_at
                    ? Carbon::parse($course->latest_applied_at)->toDateString()
                    : null,
                'batches' => $course->batches->map(fn (Batch $batch) => [
                    'id' => $batch->id,
                    'name' => $batch->name,
                    'number' => $batch->number,
                    'students_count' => (int) $batch->student_profiles_count,
                ])->values()->all(),
            ]);

        return Inertia::render('Admin/Users/Applicants', [
            'courses' => $courses,
            'filters' => [
                'search' => $search !== '' ? $search : null,
                'status' => $status !== '' ? $status : null,
            ],
            'statuses' => $this->enrollmentStatusOptions(),
        ]);
    }

    public function courseApplicants(Request $request, Course $course): Response
    {
        Gate::authorize('viewAny', User::class);

        abort_unless($course->enrollments()->exists(), 404);

        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();
        $batchId = $request->integer('batch') ?: null;

        $applicantsQuery = User::query()
            ->with([
                'studentProfile.batch',
                'enrollments' => fn ($query) => $query->with('course')->latest('id'),
            ])
            ->whereHas('enrollments', function ($query) use ($course, $status) {
                $query->where('course_id', $course->id);

                if ($status !== '') {
                    $query->where('status', $status);
                }
            })
            ->when(
                $batchId !== null,
                fn ($query) => $query->whereHas(
                    'studentProfile',
                    fn ($profile) => $profile->where('batch_id', $batchId),
                ),
            )
            ->when(
                $search !== '',
                fn ($query) => $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                }),
            )
            ->orderBy('name');

        $applicants = $applicantsQuery
            ->get()
            ->map(fn (User $user) => $this->transformApplicant($user, $course->id))
            ->values();

        $batches = $course->batches()
            ->withCount('studentProfiles')
            ->orderBy('number')
            ->get()
            ->map(fn (Batch $batch) => [
                'id' => $batch->id,
                'name' => $batch->name,
                'number' => $batch->number,
                'students_count' => (int) $batch->student_profiles_count,
            ])
            ->values()
            ->all();

        $statusCounts = [
            'pending' => (int) $course->enrollments()->where('status', EnrollmentStatus::PendingPayment)->count(),
            'active' => (int) $course->enrollments()->where('status', EnrollmentStatus::Active)->count(),
            'completed' => (int) $course->enrollments()->where('status', EnrollmentStatus::Completed)->count(),
        ];

        return Inertia::render('Admin/Users/CourseApplicants', [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'status' => $course->status->value,
                'status_label' => $course->status->label(),
                'applicants_count' => $applicants->count(),
                'pending_count' => $statusCounts['pending'],
                'active_count' => $statusCounts['active'],
                'completed_count' => $statusCounts['completed'],
            ],
            'applicants' => [
                'data' => $applicants,
                'total' => $applicants->count(),
            ],
            'batches' => $batches,
            'filters' => [
                'search' => $search !== '' ? $search : null,
                'status' => $status !== '' ? $status : null,
                'batch' => $batchId,
            ],
            'statuses' => $this->enrollmentStatusOptions(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('Admin/Users/Form', [
            'user' => null,
            'roles' => $this->roleOptions(),
            'permissionMatrix' => RolePermissions::matrix(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        DB::transaction(function () use ($validated) {
            $isStudent = ($validated['role'] ?? null) === 'student'
                || Role::query()->where('key', $validated['role'])->value('base_role') === 'student';
            $idPassport = isset($validated['id_passport']) ? trim((string) $validated['id_passport']) : '';
            $password = $isStudent && $idPassport !== ''
                ? $idPassport
                : $validated['password'];

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $password,
                'role' => $validated['role'],
                'is_active' => $validated['is_active'] ?? true,
                'email_verified_at' => now(),
            ]);

            if ($user->isStudent()) {
                $user->studentProfile()->create([
                    'id_passport' => $validated['id_passport'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                    'affiliation' => $validated['affiliation'] ?? null,
                    'country' => $validated['country'] ?? null,
                    'certificates_note' => $validated['certificates_note'] ?? null,
                ]);
            }
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    public function edit(User $user): Response
    {
        Gate::authorize('update', $user);

        $user->load('studentProfile');

        return Inertia::render('Admin/Users/Form', [
            'user' => [
                ...$this->transform($user),
                'id_passport' => $user->studentProfile?->id_passport,
                'phone' => $user->studentProfile?->phone,
                'country' => $user->studentProfile?->country,
                'certificates_note' => $user->studentProfile?->certificates_note,
            ],
            'roles' => $this->roleOptions(),
            'permissionMatrix' => RolePermissions::matrix(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        if (
            $user->isAdmin()
            && (
                Role::query()->where('key', $validated['role'])->value('base_role') !== 'admin'
                || ($validated['is_active'] === false)
            )
            && $this->activeAdminCountExcluding($user) < 1
        ) {
            return back()->withErrors([
                'role' => 'The academy must keep at least one active admin.',
            ]);
        }

        DB::transaction(function () use ($user, $validated) {
            $payload = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'is_active' => $validated['is_active'],
            ];

            if (! empty($validated['password'])) {
                $payload['password'] = $validated['password'];
            }

            $user->update($payload);

            if ($user->fresh()->isStudent()) {
                $user->studentProfile()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'id_passport' => $validated['id_passport'] ?? null,
                        'phone' => $validated['phone'] ?? null,
                        'affiliation' => $validated['affiliation'] ?? null,
                        'country' => $validated['country'] ?? null,
                        'certificates_note' => $validated['certificates_note'] ?? null,
                    ],
                );
            } else {
                $user->studentProfile()?->delete();
            }
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function transform(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->roleKey(),
            'role_label' => $user->roleLabel(),
            'is_active' => $user->is_active,
            'permissions' => $user->permissionValues(),
            'id_passport' => $user->studentProfile?->id_passport,
            'affiliation' => $user->studentProfile?->affiliation,
            'batch' => $user->studentProfile?->batch?->name,
            'applications_count' => (int) ($user->enrollments_count ?? $user->enrollments()->count()),
            'created_at' => $user->created_at?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function transformApplicant(User $user, ?int $courseId = null): array
    {
        $profile = $user->studentProfile;
        $applications = $user->enrollments
            ->map(fn (Enrollment $enrollment) => $this->transformEnrollment($enrollment))
            ->values()
            ->all();

        $courseEnrollment = $courseId === null
            ? null
            : $user->enrollments->first(fn (Enrollment $enrollment) => (int) $enrollment->course_id === (int) $courseId);

        $courseApplication = $courseEnrollment
            ? $this->transformEnrollment($courseEnrollment)
            : null;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => $user->is_active,
            'role' => $user->roleKey(),
            'role_label' => $user->roleLabel(),
            'created_at' => $user->created_at?->toDateString(),
            'phone' => $profile?->phone,
            'id_passport' => $profile?->id_passport,
            'affiliation' => $profile?->affiliation,
            'country' => $profile?->country,
            'certificates_note' => $profile?->certificates_note,
            'photo_url' => $user->photoUrl(),
            'batch' => $profile?->batch?->name,
            'batch_id' => $profile?->batch_id,
            'applications_count' => count($applications),
            'applications' => $applications,
            'course_application' => $courseApplication,
            'application_status' => $courseApplication['status'] ?? null,
            'application_status_label' => $courseApplication['status_label'] ?? null,
            'applied_at' => $courseApplication['applied_at'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function transformEnrollment(Enrollment $enrollment): array
    {
        $status = $enrollment->status instanceof EnrollmentStatus
            ? $enrollment->status
            : EnrollmentStatus::tryFrom((string) $enrollment->getRawOriginal('status'));

        return [
            'id' => $enrollment->id,
            'course_id' => $enrollment->course_id,
            'course' => $enrollment->course?->title,
            'status' => $status?->value ?? (string) $enrollment->getRawOriginal('status'),
            'status_label' => $status?->label() ?? (string) $enrollment->getRawOriginal('status'),
            'applied_at' => $enrollment->created_at?->toDateString(),
            'paid_at' => $enrollment->paid_at?->toDateString(),
            'unlocked_at' => $enrollment->unlocked_at?->toDateString(),
            'amount_paid' => $enrollment->amount_paid_cents > 0
                ? strtoupper((string) $enrollment->currency).' '.number_format($enrollment->amount_paid_cents / 100, 2)
                : null,
            'payment_reference' => $enrollment->payment_reference,
            'progress_percent' => $enrollment->progress_percent ?? 0,
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    protected function enrollmentStatusOptions(): array
    {
        return collect(EnrollmentStatus::cases())->map(fn ($case) => [
            'value' => $case->value,
            'label' => $case->label(),
        ])->values()->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    protected function roleOptions(): array
    {
        return Role::query()
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get(['key', 'name'])
            ->map(fn (Role $item) => [
                'value' => $item->key,
                'label' => $item->name,
            ])
            ->values()
            ->all();
    }

    protected function activeAdminCountExcluding(User $user): int
    {
        return User::query()
            ->whereHas('roleDefinition', fn ($query) => $query->where('base_role', 'admin'))
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->count();
    }
}
