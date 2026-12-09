<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLearnerRequest;
use App\Http\Requests\Admin\UpdateLearnerRequest;
use App\Models\ActivityLog;
use App\Models\AttendanceRecord;
use App\Models\Certificate;
use App\Models\Role;
use App\Models\User;
use App\Support\AcademicId;
use App\Support\Countries;
use App\Support\Impersonation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LearnerController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));

        $learners = User::query()
            ->whereIn('role', $this->learnerRoleKeys())
            ->with(['studentProfile.batch'])
            ->withCount('enrollments')
            ->when(
                $search !== '',
                function ($query) use ($search) {
                    $needle = '%'.$search.'%';
                    $idNeedle = '%'.mb_strtoupper($search).'%';

                    $query->where(function ($inner) use ($needle, $idNeedle, $search) {
                        $inner->where('name', 'like', $needle)
                            ->orWhere('email', 'like', $needle)
                            ->orWhereHas('studentProfile', function ($profile) use ($needle, $idNeedle, $search) {
                                $profile->where('academic_id', 'like', $needle)
                                    ->orWhere('phone', 'like', $needle)
                                    ->orWhere('id_passport', 'like', $idNeedle);

                                if (ctype_digit($search)) {
                                    $profile->orWhere('user_id', (int) $search);
                                }
                            });
                    });
                },
            )
            ->latest()
            ->paginate(40)
            ->withQueryString()
            ->through(fn (User $learner) => $this->transform($learner));

        return Inertia::render('Admin/Learners/Index', [
            'learners' => $learners,
            'filters' => [
                'search' => $search !== '' ? $search : null,
            ],
            'can' => [
                'create' => $request->user()->can('create', User::class),
                'impersonate' => $request->user()->isAdmin() && ! Impersonation::active($request),
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('Admin/Learners/Form', [
            'learner' => null,
        ]);
    }

    public function store(StoreLearnerRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => UserRole::Learner->value,
                'is_active' => $validated['is_active'] ?? true,
                'email_verified_at' => now(),
            ]);

            $user->rememberAdminPassword($validated['password']);

            $user->studentProfile()->create([
                'academic_id' => filled($validated['academic_id'] ?? null)
                    ? $validated['academic_id']
                    : AcademicId::next(),
                'id_passport' => $validated['id_passport'],
                'phone' => $validated['phone'] ?? null,
                'affiliation' => $validated['affiliation'],
                'country' => $validated['country'] ?? null,
                'governorate' => $validated['governorate'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'certificates_note' => $validated['certificates_note'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.learners.index')
            ->with('success', __('admin.learners.flash.created'));
    }

    public function show(User $user): Response
    {
        Gate::authorize('view', $user);
        abort_unless($user->roleBase() === UserRole::Learner, 404);

        $profile = $user->studentProfile()->firstOrCreate([]);
        AcademicId::assignTo($profile);
        $profile->refresh();

        $profile->loadMissing(['batch', 'jobTitle']);

        $enrollments = $user->enrollments()
            ->with('course:id,title,type,price_cents,currency')
            ->latest('id')
            ->get()
            ->map(function ($enrollment) use ($profile) {
                $isPaid = $enrollment->paid_at !== null && (int) $enrollment->amount_paid_cents > 0;
                $course = $enrollment->course;

                return [
                    'id' => $enrollment->id,
                    'course_id' => $enrollment->course_id,
                    'course_title' => $course?->title,
                    'batch_name' => $profile->batch?->name,
                    'status' => $enrollment->status->value,
                    'status_label' => $enrollment->status->label(),
                    'is_paid' => $isPaid,
                    'can_mark_paid' => ! $isPaid
                        && $enrollment->status !== EnrollmentStatus::Cancelled
                        && $course !== null
                        && ! $course->isFree(),
                    'can_revoke_paid' => $isPaid,
                    'suggested_amount' => round(((int) ($course?->price_cents ?? 0)) / 100, 2),
                    'amount_paid_label' => 'EGP '.number_format(((int) $enrollment->amount_paid_cents) / 100, 2, '.', ','),
                    'payment_revoked_at_human' => $enrollment->payment_revoked_at
                        ?->timezone(config('app.timezone'))
                        ->format('Y-m-d H:i'),
                    'payment_revocation_note' => $enrollment->payment_revocation_note,
                    'enrolled_at' => $enrollment->created_at?->toIso8601String(),
                    'enrolled_at_human' => $enrollment->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
                    'paid_at_human' => $enrollment->paid_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
                ];
            })
            ->all();

        $attendance = AttendanceRecord::query()
            ->with(['batch:id,name', 'batch.courses:id,title'])
            ->where('user_id', $user->id)
            ->latest('session_date')
            ->latest('id')
            ->limit(200)
            ->get()
            ->map(fn (AttendanceRecord $record) => [
                'id' => $record->id,
                'session_date' => $record->session_date?->toDateString(),
                'status' => $record->status->value,
                'status_label' => $record->status->label(),
                'batch_name' => $record->batch?->name,
                'course_titles' => $record->batch?->courses?->pluck('title')->filter()->implode(' · ') ?: null,
            ])
            ->all();

        $certificates = Certificate::query()
            ->with(['course:id,title', 'batch:id,name'])
            ->where('user_id', $user->id)
            ->latest('id')
            ->get()
            ->map(fn (Certificate $certificate) => [
                'id' => $certificate->id,
                'serial' => $certificate->serial,
                'course_title' => $certificate->course?->title,
                'batch_name' => $certificate->batch?->name,
                'is_published' => $certificate->isPublished(),
                'published_at_human' => $certificate->published_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
                'issued_at_human' => $certificate->issued_at?->timezone(config('app.timezone'))->format('Y-m-d'),
            ])
            ->all();

        $activityLogs = ActivityLog::query()
            ->with('user:id,name')
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhere(function ($inner) use ($user): void {
                        $inner->where('target_type', 'user')
                            ->where('target_key', (string) $user->id);
                    })
                    ->orWhere('properties->student_id', $user->id);
            })
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (ActivityLog $log) => $log->toAdminArray())
            ->all();

        return Inertia::render('Admin/Learners/Show', [
            'learner' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'academic_id' => $profile->academic_id,
                'seating_number' => $profile->seating_number,
                'id_passport' => $profile->id_passport,
                'phone' => $profile->phone,
                'affiliation' => $profile->affiliation,
                'country' => $profile->country,
                'nationality' => Countries::label($profile->nationality),
                'job_title' => $profile->jobTitle?->label(),
                'id_document_url' => $profile->id_document_path ? route('admin.users.document', [$user->id, 'id']) : null,
                'certificate_url' => $profile->certificate_path ? route('admin.users.document', [$user->id, 'certificate']) : null,
                'governorate' => $profile->governorate,
                'date_of_birth' => $profile->date_of_birth?->toDateString(),
                'date_of_birth_human' => $profile->date_of_birth?->format('Y-m-d'),
                'photo_url' => $user->photoUrl() ?? $profile->photoUrl(),
                'batch_name' => $profile->batch?->name,
                'joined_at' => $user->created_at?->toDateString(),
            ],
            'enrollments' => $enrollments,
            'attendance' => $attendance,
            'certificates' => $certificates,
            'activityLogs' => $activityLogs,
            'can' => [
                'update' => request()->user()?->can('update', $user) ?? false,
                'delete' => request()->user()?->can('delete', $user) ?? false,
            ],
        ]);
    }

    public function edit(User $user): Response
    {
        Gate::authorize('update', $user);
        abort_unless($user->roleBase() === UserRole::Learner, 404);

        $profile = $user->studentProfile()->firstOrCreate([]);
        AcademicId::assignTo($profile);
        $profile->refresh();

        return Inertia::render('Admin/Learners/Form', [
            'learner' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'academic_id' => $profile->academic_id,
                'id_passport' => $profile->id_passport,
                'phone' => $profile->phone,
                'affiliation' => $profile->affiliation,
                'country' => $profile->country,
                'governorate' => $profile->governorate,
                'date_of_birth' => $profile->date_of_birth?->toDateString(),
                'certificates_note' => $profile->certificates_note,
            ],
        ]);
    }

    public function update(UpdateLearnerRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->roleBase() === UserRole::Learner, 404);

        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated) {
            $payload = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'is_active' => $validated['is_active'],
            ];

            if (! empty($validated['password'])) {
                $payload['password'] = $validated['password'];
            }

            $user->update($payload);

            if (! empty($validated['password'])) {
                $user->rememberAdminPassword($validated['password']);
            }

            $user->studentProfile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'academic_id' => $validated['academic_id'],
                    'id_passport' => $validated['id_passport'],
                    'phone' => $validated['phone'] ?? null,
                    'affiliation' => $validated['affiliation'],
                    'country' => $validated['country'] ?? null,
                    'governorate' => $validated['governorate'] ?? null,
                    'date_of_birth' => $validated['date_of_birth'] ?? null,
                    'certificates_note' => $validated['certificates_note'] ?? null,
                ],
            );
        });

        return redirect()
            ->route('admin.learners.index')
            ->with('success', __('admin.learners.flash.updated'));
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);
        abort_unless($user->roleBase() === UserRole::Learner, 404);

        $user->delete();

        return redirect()
            ->route('admin.learners.index')
            ->with('success', __('admin.learners.flash.deleted'));
    }

    /**
     * @return list<string>
     */
    protected function learnerRoleKeys(): array
    {
        $keys = Role::query()
            ->where('base_role', UserRole::Learner->value)
            ->pluck('key')
            ->map(fn ($key) => (string) $key)
            ->values()
            ->all();

        return $keys !== [] ? $keys : [UserRole::Learner->value];
    }

    /**
     * @return array<string, mixed>
     */
    protected function transform(User $learner): array
    {
        $profile = $learner->studentProfile;

        if ($profile) {
            AcademicId::assignTo($profile);
            $profile->refresh();
        }

        return [
            'id' => $learner->id,
            'name' => $learner->name,
            'email' => $learner->email,
            'is_active' => $learner->is_active,
            'academic_id' => $profile?->academic_id,
            'seating_number' => $profile?->seating_number,
            'id_passport' => $profile?->id_passport,
            'affiliation' => $profile?->affiliation,
            'batch' => $profile?->batch?->name,
            'enrollments_count' => (int) ($learner->enrollments_count ?? 0),
            'photo_url' => $learner->photoUrl(),
            'profile_url' => route('admin.learners.show', $learner),
            'created_at' => $learner->created_at?->toDateString(),
        ];
    }
}
