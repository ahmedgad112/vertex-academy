<?php

namespace App\Support;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\AttendanceRecord;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class AdminReportsPresenter
{
    public const SECTIONS = [
        'revenue',
        'paid-enrollments',
        'pending-payments',
        'learners',
        'active-enrollments',
        'courses',
        'batches',
        'certificates',
        'attendance',
        'batch-learners',
        'course-enrollments',
    ];

    /**
     * @param  array{from?: string|null, to?: string|null, batch_id?: int|null, course_id?: int|null}  $filters
     * @return array<string, mixed>
     */
    public static function toArray(array $filters = []): array
    {
        [$from, $to, $batchId, $courseId] = self::normalizeFilters($filters);

        $revenueQuery = self::paidRevenueQuery($from, $to, $batchId, $courseId);
        $revenueCents = (int) (clone $revenueQuery)->sum('amount_paid_cents');
        $paidEnrollments = (int) (clone $revenueQuery)->count();

        $pendingPayments = (int) self::pendingPaymentsQuery($from, $to, $batchId, $courseId)->count();
        $learnersTotal = (int) self::learnersQuery($batchId)->count();
        $activeEnrollments = (int) self::activeEnrollmentsQuery($from, $to, $batchId, $courseId)->count();
        $certificates = self::certificateCounts($from, $to, $batchId, $courseId);
        $attendance = self::attendanceSummary($from, $to, $batchId);

        return [
            'summary' => [
                'revenue_cents' => $revenueCents,
                'revenue_label' => self::moneyLabel($revenueCents),
                'currency' => 'EGP',
                'paid_enrollments' => $paidEnrollments,
                'pending_payments' => $pendingPayments,
                'learners_total' => $learnersTotal,
                'active_enrollments' => $activeEnrollments,
                'courses_total' => Course::query()->count(),
                'batches_total' => Batch::query()->count(),
                'certificates_published' => $certificates['published'],
                'attendance_records' => $attendance['total'],
            ],
            'learners_per_batch' => self::learnersPerBatch($batchId),
            'enrollments_per_course' => self::enrollmentsPerCourse($from, $to, $batchId, $courseId),
            'certificates' => $certificates,
            'attendance' => $attendance,
            'batch_options' => self::batchOptions(),
            'course_options' => self::courseOptions(),
            'filters' => [
                'from' => $from?->toDateString(),
                'to' => $to?->toDateString(),
                'batch_id' => $batchId,
                'course_id' => $courseId,
            ],
        ];
    }

    /**
     * @param  array{from?: string|null, to?: string|null, batch_id?: int|null, course_id?: int|null, status?: string|null}  $filters
     * @return array{section: string, title_key: string, columns: list<array{key: string, label_key: string}>, rows: list<array<string, mixed>>, filters: array<string, mixed>, meta: array<string, mixed>}
     */
    public static function detail(string $section, array $filters = []): array
    {
        if (! in_array($section, self::SECTIONS, true)) {
            throw new InvalidArgumentException("Unknown reports section [{$section}].");
        }

        [$from, $to, $batchId, $courseId] = self::normalizeFilters($filters);
        $status = trim((string) ($filters['status'] ?? ''));

        return match ($section) {
            'revenue', 'paid-enrollments' => self::enrollmentDetail(
                section: $section,
                titleKey: $section === 'revenue' ? 'admin.reports.detail.revenue' : 'admin.reports.detail.paid_enrollments',
                query: self::paidRevenueQuery($from, $to, $batchId, $courseId),
                from: $from,
                to: $to,
                batchId: $batchId,
                courseId: $courseId,
            ),
            'pending-payments' => self::enrollmentDetail(
                section: $section,
                titleKey: 'admin.reports.detail.pending_payments',
                query: self::pendingPaymentsQuery($from, $to, $batchId, $courseId),
                from: $from,
                to: $to,
                batchId: $batchId,
                courseId: $courseId,
            ),
            'active-enrollments' => self::enrollmentDetail(
                section: $section,
                titleKey: 'admin.reports.detail.active_enrollments',
                query: self::activeEnrollmentsQuery($from, $to, $batchId, $courseId),
                from: $from,
                to: $to,
                batchId: $batchId,
                courseId: $courseId,
            ),
            'course-enrollments' => self::enrollmentDetail(
                section: $section,
                titleKey: 'admin.reports.detail.course_enrollments',
                query: Enrollment::query()
                    ->when($from, fn (Builder $query) => $query->where('created_at', '>=', $from))
                    ->when($to, fn (Builder $query) => $query->where('created_at', '<=', $to))
                    ->when($courseId, fn (Builder $query) => $query->where('course_id', $courseId))
                    ->when(
                        $batchId,
                        fn (Builder $query) => $query->whereHas(
                            'user.studentProfile',
                            fn (Builder $profile) => $profile->where('batch_id', $batchId),
                        ),
                    ),
                from: $from,
                to: $to,
                batchId: $batchId,
                courseId: $courseId,
            ),
            'learners', 'batch-learners' => self::learnersDetail($section, $from, $to, $batchId, $courseId),
            'courses' => self::coursesDetail($from, $to, $batchId, $courseId),
            'batches' => self::batchesDetail($batchId),
            'certificates' => self::certificatesDetail($status, $from, $to, $batchId, $courseId),
            'attendance' => self::attendanceDetail($status, $from, $to, $batchId),
            default => throw new InvalidArgumentException("Unknown reports section [{$section}]."),
        };
    }

    /**
     * @param  Builder<Enrollment>  $query
     * @return array{section: string, title_key: string, columns: list<array{key: string, label_key: string}>, rows: list<array<string, mixed>>, filters: array<string, mixed>, meta: array<string, mixed>}
     */
    protected static function enrollmentDetail(
        string $section,
        string $titleKey,
        Builder $query,
        ?Carbon $from,
        ?Carbon $to,
        ?int $batchId,
        ?int $courseId,
    ): array {
        $rows = $query
            ->with(['user.studentProfile.batch', 'course:id,title'])
            ->latest('id')
            ->limit(500)
            ->get()
            ->map(function (Enrollment $enrollment) {
                $profile = $enrollment->user?->studentProfile;

                return [
                    'id' => $enrollment->id,
                    'learner_name' => $enrollment->user?->name ?? '—',
                    'serial_number' => $profile?->academic_id ?: '—',
                    'email' => $enrollment->user?->email ?? '—',
                    'course_title' => $enrollment->course?->title ?? '—',
                    'batch_name' => $profile?->batch?->name ?? '—',
                    'status' => $enrollment->status->label(),
                    'amount_paid_label' => self::moneyLabel((int) $enrollment->amount_paid_cents),
                    'paid_at' => $enrollment->paid_at?->timezone(config('app.timezone'))->format('Y-m-d H:i') ?? '—',
                    'enrolled_at' => $enrollment->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i') ?? '—',
                ];
            })
            ->values()
            ->all();

        return [
            'section' => $section,
            'title_key' => $titleKey,
            'columns' => [
                ['key' => 'learner_name', 'label_key' => 'admin.reports.col.learner'],
                ['key' => 'serial_number', 'label_key' => 'admin.reports.col.serial_number'],
                ['key' => 'email', 'label_key' => 'admin.reports.col.email'],
                ['key' => 'course_title', 'label_key' => 'admin.reports.col.course'],
                ['key' => 'batch_name', 'label_key' => 'admin.reports.col.batch'],
                ['key' => 'status', 'label_key' => 'admin.reports.col.status'],
                ['key' => 'amount_paid_label', 'label_key' => 'admin.reports.col.amount'],
                ['key' => 'paid_at', 'label_key' => 'admin.reports.col.paid_at'],
                ['key' => 'enrolled_at', 'label_key' => 'admin.reports.col.enrolled_at'],
            ],
            'rows' => $rows,
            'filters' => self::filtersPayload($from, $to, $batchId, $courseId),
            'meta' => ['count' => count($rows)],
        ];
    }

    /**
     * @return array{section: string, title_key: string, columns: list<array{key: string, label_key: string}>, rows: list<array<string, mixed>>, filters: array<string, mixed>, meta: array<string, mixed>}
     */
    protected static function learnersDetail(
        string $section,
        ?Carbon $from,
        ?Carbon $to,
        ?int $batchId,
        ?int $courseId,
    ): array {
        $rows = self::learnersQuery($batchId)
            ->with(['studentProfile.batch'])
            ->when(
                $courseId,
                fn (Builder $query) => $query->whereHas(
                    'enrollments',
                    fn (Builder $enrollments) => $enrollments->where('course_id', $courseId),
                ),
            )
            ->orderBy('name')
            ->limit(500)
            ->get()
            ->map(fn (User $learner) => [
                'id' => $learner->id,
                'learner_name' => $learner->name,
                'serial_number' => $learner->studentProfile?->academic_id ?: '—',
                'email' => $learner->email,
                'phone' => $learner->studentProfile?->phone ?: '—',
                'batch_name' => $learner->studentProfile?->batch?->name ?: '—',
                'joined_at' => $learner->created_at?->toDateString() ?? '—',
            ])
            ->values()
            ->all();

        return [
            'section' => $section,
            'title_key' => $section === 'batch-learners'
                ? 'admin.reports.detail.batch_learners'
                : 'admin.reports.detail.learners',
            'columns' => [
                ['key' => 'learner_name', 'label_key' => 'admin.reports.col.learner'],
                ['key' => 'serial_number', 'label_key' => 'admin.reports.col.serial_number'],
                ['key' => 'email', 'label_key' => 'admin.reports.col.email'],
                ['key' => 'phone', 'label_key' => 'admin.reports.col.phone'],
                ['key' => 'batch_name', 'label_key' => 'admin.reports.col.batch'],
                ['key' => 'joined_at', 'label_key' => 'admin.reports.col.joined_at'],
            ],
            'rows' => $rows,
            'filters' => self::filtersPayload($from, $to, $batchId, $courseId),
            'meta' => ['count' => count($rows)],
        ];
    }

    /**
     * @return array{section: string, title_key: string, columns: list<array{key: string, label_key: string}>, rows: list<array<string, mixed>>, filters: array<string, mixed>, meta: array<string, mixed>}
     */
    protected static function coursesDetail(?Carbon $from, ?Carbon $to, ?int $batchId, ?int $courseId): array
    {
        $rows = self::enrollmentsPerCourse($from, $to, $batchId, $courseId);

        if ($courseId === null && $rows === []) {
            $rows = Course::query()
                ->orderBy('title')
                ->get(['id', 'title'])
                ->map(fn (Course $course) => [
                    'id' => $course->id,
                    'title' => $course->title,
                    'enrollments' => 0,
                ])
                ->values()
                ->all();
        }

        return [
            'section' => 'courses',
            'title_key' => 'admin.reports.detail.courses',
            'columns' => [
                ['key' => 'title', 'label_key' => 'admin.reports.col.course'],
                ['key' => 'enrollments', 'label_key' => 'admin.reports.col.enrollments'],
            ],
            'rows' => $rows,
            'filters' => self::filtersPayload($from, $to, $batchId, $courseId),
            'meta' => ['count' => count($rows)],
        ];
    }

    /**
     * @return array{section: string, title_key: string, columns: list<array{key: string, label_key: string}>, rows: list<array<string, mixed>>, filters: array<string, mixed>, meta: array<string, mixed>}
     */
    protected static function batchesDetail(?int $batchId): array
    {
        $rows = self::learnersPerBatch($batchId);

        return [
            'section' => 'batches',
            'title_key' => 'admin.reports.detail.batches',
            'columns' => [
                ['key' => 'name', 'label_key' => 'admin.reports.col.batch'],
                ['key' => 'learners', 'label_key' => 'admin.reports.col.learners'],
            ],
            'rows' => $rows,
            'filters' => self::filtersPayload(null, null, $batchId, null),
            'meta' => ['count' => count($rows)],
        ];
    }

    /**
     * @return array{section: string, title_key: string, columns: list<array{key: string, label_key: string}>, rows: list<array<string, mixed>>, filters: array<string, mixed>, meta: array<string, mixed>}
     */
    protected static function certificatesDetail(
        string $status,
        ?Carbon $from,
        ?Carbon $to,
        ?int $batchId,
        ?int $courseId,
    ): array {
        $query = Certificate::query()
            ->with(['user.studentProfile', 'course:id,title', 'batch:id,name'])
            ->when($courseId, fn (Builder $builder) => $builder->where('course_id', $courseId))
            ->when($batchId, fn (Builder $builder) => $builder->where('batch_id', $batchId));

        if ($status === 'published') {
            $query->whereNotNull('published_at')
                ->when($from, fn (Builder $builder) => $builder->where('published_at', '>=', $from))
                ->when($to, fn (Builder $builder) => $builder->where('published_at', '<=', $to));
            $titleKey = 'admin.reports.detail.certificates_published';
        } elseif ($status === 'unpublished') {
            $query->whereNull('published_at')
                ->when($from, fn (Builder $builder) => $builder->where('created_at', '>=', $from))
                ->when($to, fn (Builder $builder) => $builder->where('created_at', '<=', $to));
            $titleKey = 'admin.reports.detail.certificates_unpublished';
        } else {
            $titleKey = 'admin.reports.detail.certificates';
        }

        $rows = $query->latest('id')->limit(500)->get()->map(fn (Certificate $certificate) => [
            'id' => $certificate->id,
            'learner_name' => $certificate->user?->name ?? '—',
            'serial_number' => $certificate->user?->studentProfile?->academic_id ?: '—',
            'certificate_serial' => $certificate->serial ?: '—',
            'course_title' => $certificate->course?->title ?? '—',
            'batch_name' => $certificate->batch?->name ?? '—',
            'published_at' => $certificate->published_at?->timezone(config('app.timezone'))->format('Y-m-d H:i') ?? '—',
            'issued_at' => $certificate->issued_at?->timezone(config('app.timezone'))->format('Y-m-d') ?? '—',
        ])->values()->all();

        return [
            'section' => 'certificates',
            'title_key' => $titleKey,
            'columns' => [
                ['key' => 'learner_name', 'label_key' => 'admin.reports.col.learner'],
                ['key' => 'serial_number', 'label_key' => 'admin.reports.col.serial_number'],
                ['key' => 'certificate_serial', 'label_key' => 'admin.reports.col.certificate_serial'],
                ['key' => 'course_title', 'label_key' => 'admin.reports.col.course'],
                ['key' => 'batch_name', 'label_key' => 'admin.reports.col.batch'],
                ['key' => 'published_at', 'label_key' => 'admin.reports.col.published_at'],
                ['key' => 'issued_at', 'label_key' => 'admin.reports.col.issued_at'],
            ],
            'rows' => $rows,
            'filters' => array_merge(self::filtersPayload($from, $to, $batchId, $courseId), [
                'status' => in_array($status, ['published', 'unpublished'], true) ? $status : null,
            ]),
            'meta' => ['count' => count($rows), 'status' => $status !== '' ? $status : 'all'],
        ];
    }

    /**
     * @return array{section: string, title_key: string, columns: list<array{key: string, label_key: string}>, rows: list<array<string, mixed>>, filters: array<string, mixed>, meta: array<string, mixed>}
     */
    protected static function attendanceDetail(
        string $status,
        ?Carbon $from,
        ?Carbon $to,
        ?int $batchId,
    ): array {
        $query = AttendanceRecord::query()
            ->with(['student.studentProfile', 'batch:id,name'])
            ->when($from, fn (Builder $builder) => $builder->whereDate('session_date', '>=', $from->toDateString()))
            ->when($to, fn (Builder $builder) => $builder->whereDate('session_date', '<=', $to->toDateString()))
            ->when($batchId, fn (Builder $builder) => $builder->where('batch_id', $batchId));

        $titleKey = 'admin.reports.detail.attendance';

        if ($status === 'attended') {
            $query->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late]);
            $titleKey = 'admin.reports.detail.attendance_attended';
        } elseif ($status === AttendanceStatus::Present->value) {
            $query->where('status', AttendanceStatus::Present);
            $titleKey = 'admin.reports.detail.attendance_present';
        } elseif ($status === AttendanceStatus::Late->value) {
            $query->where('status', AttendanceStatus::Late);
            $titleKey = 'admin.reports.detail.attendance_late';
        } elseif ($status === AttendanceStatus::Absent->value) {
            $query->where('status', AttendanceStatus::Absent);
            $titleKey = 'admin.reports.detail.attendance_absent';
        }

        $rows = $query->latest('session_date')->latest('id')->limit(500)->get()->map(function (AttendanceRecord $record) {
            return [
                'id' => $record->id,
                'learner_name' => $record->student?->name ?? '—',
                'serial_number' => $record->student?->studentProfile?->academic_id ?: '—',
                'batch_name' => $record->batch?->name ?? '—',
                'session_date' => $record->session_date?->toDateString() ?? '—',
                'status' => $record->status->label(),
            ];
        })->values()->all();

        return [
            'section' => 'attendance',
            'title_key' => $titleKey,
            'columns' => [
                ['key' => 'learner_name', 'label_key' => 'admin.reports.col.learner'],
                ['key' => 'serial_number', 'label_key' => 'admin.reports.col.serial_number'],
                ['key' => 'batch_name', 'label_key' => 'admin.reports.col.batch'],
                ['key' => 'session_date', 'label_key' => 'admin.reports.col.session_date'],
                ['key' => 'status', 'label_key' => 'admin.reports.col.status'],
            ],
            'rows' => $rows,
            'filters' => array_merge(self::filtersPayload($from, $to, $batchId, null), [
                'status' => $status !== '' ? $status : null,
            ]),
            'meta' => ['count' => count($rows), 'status' => $status !== '' ? $status : 'all'],
        ];
    }

    /**
     * @return Builder<Enrollment>
     */
    protected static function paidRevenueQuery(?Carbon $from, ?Carbon $to, ?int $batchId, ?int $courseId): Builder
    {
        return Enrollment::query()
            ->whereNotNull('paid_at')
            ->where('amount_paid_cents', '>', 0)
            ->when($from, fn (Builder $query) => $query->where('paid_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('paid_at', '<=', $to))
            ->when($courseId, fn (Builder $query) => $query->where('course_id', $courseId))
            ->when(
                $batchId,
                fn (Builder $query) => $query->whereHas(
                    'user.studentProfile',
                    fn (Builder $profile) => $profile->where('batch_id', $batchId),
                ),
            );
    }

    /**
     * @return Builder<Enrollment>
     */
    protected static function pendingPaymentsQuery(?Carbon $from, ?Carbon $to, ?int $batchId, ?int $courseId): Builder
    {
        return Enrollment::query()
            ->where('status', EnrollmentStatus::PendingPayment)
            ->when($from, fn (Builder $query) => $query->where('created_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('created_at', '<=', $to))
            ->when($courseId, fn (Builder $query) => $query->where('course_id', $courseId))
            ->when(
                $batchId,
                fn (Builder $query) => $query->whereHas(
                    'user.studentProfile',
                    fn (Builder $profile) => $profile->where('batch_id', $batchId),
                ),
            );
    }

    /**
     * @return Builder<Enrollment>
     */
    protected static function activeEnrollmentsQuery(?Carbon $from, ?Carbon $to, ?int $batchId, ?int $courseId): Builder
    {
        return Enrollment::query()
            ->unlocked()
            ->when($from, fn (Builder $query) => $query->where('created_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('created_at', '<=', $to))
            ->when($courseId, fn (Builder $query) => $query->where('course_id', $courseId))
            ->when(
                $batchId,
                fn (Builder $query) => $query->whereHas(
                    'user.studentProfile',
                    fn (Builder $profile) => $profile->where('batch_id', $batchId),
                ),
            );
    }

    /**
     * @return Builder<User>
     */
    protected static function learnersQuery(?int $batchId): Builder
    {
        return User::query()
            ->where('role', UserRole::Learner->value)
            ->when(
                $batchId,
                fn (Builder $query) => $query->whereHas(
                    'studentProfile',
                    fn (Builder $profile) => $profile->where('batch_id', $batchId),
                ),
            );
    }

    /**
     * @return list<array{id: int, name: string, learners: int}>
     */
    protected static function learnersPerBatch(?int $batchId): array
    {
        $counts = StudentProfile::query()
            ->selectRaw('batch_id, COUNT(*) as learners_count')
            ->whereNotNull('batch_id')
            ->when($batchId, fn (Builder $query) => $query->where('batch_id', $batchId))
            ->groupBy('batch_id')
            ->pluck('learners_count', 'batch_id');

        return Batch::query()
            ->orderBy('number')
            ->when($batchId, fn (Builder $query) => $query->whereKey($batchId))
            ->get(['id', 'name', 'number'])
            ->map(fn (Batch $batch) => [
                'id' => $batch->id,
                'name' => $batch->name,
                'learners' => (int) ($counts[$batch->id] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, title: string, enrollments: int}>
     */
    protected static function enrollmentsPerCourse(
        ?Carbon $from,
        ?Carbon $to,
        ?int $batchId,
        ?int $courseId,
    ): array {
        $counts = Enrollment::query()
            ->selectRaw('course_id, COUNT(*) as enrollments_count')
            ->when($from, fn (Builder $query) => $query->where('created_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('created_at', '<=', $to))
            ->when($courseId, fn (Builder $query) => $query->where('course_id', $courseId))
            ->when(
                $batchId,
                fn (Builder $query) => $query->whereHas(
                    'user.studentProfile',
                    fn (Builder $profile) => $profile->where('batch_id', $batchId),
                ),
            )
            ->groupBy('course_id')
            ->pluck('enrollments_count', 'course_id');

        $rows = Course::query()
            ->orderBy('title')
            ->when($courseId, fn (Builder $query) => $query->whereKey($courseId))
            ->get(['id', 'title'])
            ->map(fn (Course $course) => [
                'id' => $course->id,
                'title' => $course->title,
                'enrollments' => (int) ($counts[$course->id] ?? 0),
            ]);

        if ($courseId === null) {
            $rows = $rows->filter(fn (array $row) => $row['enrollments'] > 0);
        }

        return $rows->values()->all();
    }

    /**
     * @return array{published: int, unpublished: int, total: int}
     */
    protected static function certificateCounts(
        ?Carbon $from,
        ?Carbon $to,
        ?int $batchId,
        ?int $courseId,
    ): array {
        $base = Certificate::query()
            ->when($courseId, fn (Builder $query) => $query->where('course_id', $courseId))
            ->when($batchId, fn (Builder $query) => $query->where('batch_id', $batchId));

        $published = (int) (clone $base)
            ->whereNotNull('published_at')
            ->when($from, fn (Builder $query) => $query->where('published_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('published_at', '<=', $to))
            ->count();

        $unpublished = (int) (clone $base)
            ->whereNull('published_at')
            ->when($from, fn (Builder $query) => $query->where('created_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('created_at', '<=', $to))
            ->count();

        return [
            'published' => $published,
            'unpublished' => $unpublished,
            'total' => $published + $unpublished,
        ];
    }

    /**
     * @return array{present: int, late: int, absent: int, total: int, attended: int}
     */
    protected static function attendanceSummary(?Carbon $from, ?Carbon $to, ?int $batchId): array
    {
        $rows = AttendanceRecord::query()
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->when($from, fn (Builder $query) => $query->whereDate('session_date', '>=', $from->toDateString()))
            ->when($to, fn (Builder $query) => $query->whereDate('session_date', '<=', $to->toDateString()))
            ->when($batchId, fn (Builder $query) => $query->where('batch_id', $batchId))
            ->groupBy('status')
            ->pluck('aggregate_count', 'status');

        $present = (int) ($rows[AttendanceStatus::Present->value] ?? 0);
        $late = (int) ($rows[AttendanceStatus::Late->value] ?? 0);
        $absent = (int) ($rows[AttendanceStatus::Absent->value] ?? 0);

        return [
            'present' => $present,
            'late' => $late,
            'absent' => $absent,
            'total' => $present + $late + $absent,
            'attended' => $present + $late,
        ];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    protected static function batchOptions(): array
    {
        return Batch::query()
            ->orderBy('number')
            ->get(['id', 'name', 'number'])
            ->map(fn (Batch $batch) => [
                'id' => $batch->id,
                'name' => $batch->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, title: string}>
     */
    protected static function courseOptions(): array
    {
        return Course::query()
            ->orderBy('title')
            ->get(['id', 'title'])
            ->map(fn (Course $course) => [
                'id' => $course->id,
                'title' => $course->title,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array{from?: string|null, to?: string|null, batch_id?: int|null, course_id?: int|null}  $filters
     * @return array{0: ?Carbon, 1: ?Carbon, 2: ?int, 3: ?int}
     */
    protected static function normalizeFilters(array $filters): array
    {
        $from = self::parseDate($filters['from'] ?? null)?->startOfDay();
        $to = self::parseDate($filters['to'] ?? null)?->endOfDay();
        $batchId = isset($filters['batch_id']) && (int) $filters['batch_id'] > 0
            ? (int) $filters['batch_id']
            : null;
        $courseId = isset($filters['course_id']) && (int) $filters['course_id'] > 0
            ? (int) $filters['course_id']
            : null;

        return [$from, $to, $batchId, $courseId];
    }

    /**
     * @return array{from: string|null, to: string|null, batch_id: int|null, course_id: int|null}
     */
    protected static function filtersPayload(?Carbon $from, ?Carbon $to, ?int $batchId, ?int $courseId): array
    {
        return [
            'from' => $from?->toDateString(),
            'to' => $to?->toDateString(),
            'batch_id' => $batchId,
            'course_id' => $courseId,
        ];
    }

    protected static function parseDate(mixed $value): ?Carbon
    {
        $raw = trim((string) $value);

        if ($raw === '') {
            return null;
        }

        try {
            return Carbon::parse($raw)->timezone(config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }

    protected static function moneyLabel(int $cents): string
    {
        return 'EGP '.number_format($cents / 100, 2, '.', ',');
    }
}
