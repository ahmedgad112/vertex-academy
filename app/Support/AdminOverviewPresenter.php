<?php

namespace App\Support;

use App\Enums\AttendanceStatus;
use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Enums\EnrollmentStatus;
use App\Enums\SiteSection;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\AttendanceRecord;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\SiteItem;
use App\Models\User;

class AdminOverviewPresenter
{
    /**
     * Full academy overview payload for the admin landing dashboard.
     *
     * @return array{
     *     stats: array<string, mixed>,
     *     flow: list<array<string, mixed>>,
     *     recent_activity: list<array<string, mixed>>,
     *     quick_links: list<array<string, mixed>>
     * }
     */
    public static function toArray(): array
    {
        $learners = User::query()->where('role', UserRole::Learner)->count();
        $courses = Course::query()->count();
        $batches = Batch::query()->count();
        $enrollments = Enrollment::query()->count();
        $paidEnrollments = Enrollment::query()
            ->whereNotNull('paid_at')
            ->where('amount_paid_cents', '>', 0)
            ->count();
        $revenueCents = (int) Enrollment::query()
            ->whereNotNull('paid_at')
            ->sum('amount_paid_cents');
        $certificates = Certificate::query()->count();

        $attendanceTotal = AttendanceRecord::query()->count();
        $attendanceAttended = AttendanceRecord::query()
            ->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late])
            ->count();
        $attendanceRate = $attendanceTotal > 0
            ? round(($attendanceAttended / $attendanceTotal) * 100, 1)
            : 0.0;

        $stats = [
            'learners' => $learners,
            'courses' => $courses,
            'batches' => $batches,
            'enrollments' => $enrollments,
            'paid_enrollments' => $paidEnrollments,
            'revenue_cents' => $revenueCents,
            'revenue_label' => self::moneyLabel($revenueCents),
            'certificates' => $certificates,
            'attendance_total' => $attendanceTotal,
            'attendance_attended' => $attendanceAttended,
            'attendance_rate' => $attendanceRate,
            'attendance_rate_label' => rtrim(rtrim(number_format($attendanceRate, 1, '.', ''), '0'), '.').'%',
            'free_courses' => Course::query()->where('type', CourseType::Free)->count(),
            'short_courses' => Course::query()->where('type', CourseType::Short)->count(),
            'paid_courses' => Course::query()->where('type', CourseType::Paid)->count(),
            'published_courses' => Course::query()->where('status', CourseStatus::Published)->count(),
            'pending_payments' => Enrollment::query()->where('status', EnrollmentStatus::PendingPayment)->count(),
        ];

        return [
            'stats' => $stats,
            'flow' => self::flow($stats),
            'recent_activity' => self::recentActivity(),
            'quick_links' => self::quickLinks(),
            'recent_enrollments' => self::recentEnrollments(),
            'site' => self::siteSummary(),
        ];
    }

    /**
     * @return list<array{id: int, learner: string, course: string, status: string, status_value: string, amount_label: ?string, created_at_human: ?string}>
     */
    protected static function recentEnrollments(): array
    {
        return Enrollment::query()
            ->with(['user:id,name', 'course:id,title'])
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (Enrollment $enrollment) => [
                'id' => $enrollment->id,
                'learner' => (string) ($enrollment->user?->name ?? '—'),
                'course' => (string) ($enrollment->course?->title ?? '—'),
                'status' => $enrollment->status?->label() ?? '',
                'status_value' => $enrollment->status?->value ?? '',
                'amount_label' => $enrollment->amount_paid_cents > 0 ? self::moneyLabel((int) $enrollment->amount_paid_cents) : null,
                'created_at_human' => $enrollment->created_at?->diffForHumans(),
            ])
            ->all();
    }

    /**
     * Public website content at a glance, for the "Website" card.
     *
     * @return array{published: int, hidden: int, faq: int, href: string}
     */
    protected static function siteSummary(): array
    {
        $live = SiteItem::query()->whereNotIn('section', self::archivedSections());

        return [
            'published' => (clone $live)->where('is_published', true)->count(),
            'hidden' => (clone $live)->where('is_published', false)->count(),
            'faq' => SiteItem::query()->where('section', SiteSection::Faq->value)->where('is_published', true)->count(),
            'href' => route('admin.site.index'),
        ];
    }

    /**
     * @return list<string>
     */
    protected static function archivedSections(): array
    {
        return collect(SiteSection::cases())
            ->filter(fn (SiteSection $section) => $section->pageRoute() === null)
            ->map(fn (SiteSection $section) => $section->value)
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $stats
     * @return list<array<string, mixed>>
     */
    protected static function flow(array $stats): array
    {
        return [
            [
                'key' => 'courses',
                'label' => __('admin.overview.flow.courses'),
                'count' => $stats['courses'],
                'href' => route('admin.courses.index'),
            ],
            [
                'key' => 'batches',
                'label' => __('admin.overview.flow.batches'),
                'count' => $stats['batches'],
                'href' => route('admin.batches.index'),
            ],
            [
                'key' => 'learners',
                'label' => __('admin.overview.flow.learners'),
                'count' => $stats['learners'],
                'href' => route('admin.learners.index'),
            ],
            [
                'key' => 'enrollments',
                'label' => __('admin.overview.flow.enrollments'),
                'count' => $stats['enrollments'],
                'href' => route('admin.reports.show', ['section' => 'course-enrollments']),
            ],
            [
                'key' => 'payments',
                'label' => __('admin.overview.flow.payments'),
                'count' => $stats['paid_enrollments'],
                'href' => route('admin.finances.index'),
            ],
            [
                'key' => 'certificates',
                'label' => __('admin.overview.flow.certificates'),
                'count' => $stats['certificates'],
                'href' => route('admin.certificates.index'),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected static function recentActivity(): array
    {
        return ActivityLog::query()
            ->with('user:id,name')
            ->latest('id')
            ->limit(12)
            ->get()
            ->map(fn (ActivityLog $log) => $log->toAdminArray())
            ->all();
    }

    /**
     * @return list<array{key: string, label: string, href: string}>
     */
    protected static function quickLinks(): array
    {
        return [
            [
                'key' => 'finances',
                'label' => __('portal.finances'),
                'href' => route('admin.finances.index'),
            ],
            [
                'key' => 'learners',
                'label' => __('portal.learners'),
                'href' => route('admin.learners.index'),
            ],
            [
                'key' => 'courses',
                'label' => __('portal.courses'),
                'href' => route('admin.courses.index'),
            ],
            [
                'key' => 'certificates',
                'label' => __('portal.certificates'),
                'href' => route('admin.certificates.index'),
            ],
            [
                'key' => 'reports',
                'label' => __('portal.reports'),
                'href' => route('admin.reports.index'),
            ],
            [
                'key' => 'batches',
                'label' => __('portal.batches'),
                'href' => route('admin.batches.index'),
            ],
            [
                'key' => 'site',
                'label' => __('portal.site'),
                'href' => route('admin.site.index'),
            ],
        ];
    }

    protected static function moneyLabel(int $cents): string
    {
        $amount = number_format($cents / 100, 2);

        if (app()->getLocale() === 'ar') {
            return $amount.' '.__('admin.finances.currency_symbol');
        }

        return __('admin.finances.currency_code').' '.$amount;
    }
}
