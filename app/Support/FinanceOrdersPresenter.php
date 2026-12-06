<?php

namespace App\Support;

use App\Enums\CourseType;
use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Builder;

class FinanceOrdersPresenter
{
    /**
     * Paid / short courses with enrollment payment rows and per-course totals.
     *
     * @param  array{course_id?: int|null, student?: string|null, id?: string|null, status?: string|null}  $filters
     * @return array{
     *     courses: list<array<string, mixed>>,
     *     summary: array{courses_count: int, enrollments_count: int, paid_count: int, pending_count: int, revenue_cents: int, revenue_label: string},
     *     course_options: list<array{id: int, title: string}>
     * }
     */
    public static function toArray(array $filters = []): array
    {
        $courseId = isset($filters['course_id']) && $filters['course_id'] !== null && $filters['course_id'] !== ''
            ? (int) $filters['course_id']
            : null;
        $student = trim((string) ($filters['student'] ?? ''));
        $id = trim((string) ($filters['id'] ?? ''));
        $statusFilter = EnrollmentStatus::tryFrom((string) ($filters['status'] ?? ''));

        $hasEnrollmentFilters = $student !== '' || $id !== '' || $statusFilter !== null;

        $courseOptions = Course::query()
            ->where('type', '!=', CourseType::Free)
            ->orderBy('title')
            ->get(['id', 'title'])
            ->map(fn (Course $course) => [
                'id' => $course->id,
                'title' => $course->title,
            ])
            ->values()
            ->all();

        $courses = Course::query()
            ->where('type', '!=', CourseType::Free)
            ->when(
                $courseId !== null && $courseId > 0,
                fn (Builder $query) => $query->whereKey($courseId),
            )
            ->with([
                'enrollments' => function ($query) use ($student, $id, $statusFilter): void {
                    $query->with('user:id,name,email')
                        ->when(
                            $statusFilter !== null,
                            fn ($enrollments) => $enrollments->where('status', $statusFilter),
                        )
                        ->when(
                            $student !== '',
                            fn ($enrollments) => $enrollments->whereHas(
                                'user',
                                fn (Builder $users) => $users->where('name', 'like', '%'.$student.'%'),
                            ),
                        )
                        ->when(
                            $id !== '' && ctype_digit($id),
                            fn ($enrollments) => $enrollments->where(function ($matcher) use ($id): void {
                                $matcher->whereKey((int) $id)
                                    ->orWhere('user_id', (int) $id);
                            }),
                        )
                        ->when(
                            $id !== '' && ! ctype_digit($id),
                            fn ($enrollments) => $enrollments->whereKey(-1),
                        )
                        ->latest('id');
                },
            ])
            ->orderBy('title')
            ->get();

        if ($hasEnrollmentFilters) {
            $courses = $courses->filter(fn (Course $course) => $course->enrollments->isNotEmpty())->values();
        }

        $presented = $courses->map(fn (Course $course) => self::courseArray($course))->all();

        return [
            'courses' => $presented,
            'summary' => self::summary($presented),
            'course_options' => $courseOptions,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function courseArray(Course $course): array
    {
        $enrollments = $course->enrollments;
        $revenueCents = (int) $enrollments
            ->filter(fn (Enrollment $enrollment) => $enrollment->paid_at !== null)
            ->sum('amount_paid_cents');

        return [
            'id' => $course->id,
            'title' => $course->title,
            'type' => $course->type->value,
            'type_label' => $course->type->label(),
            'price_cents' => $course->price_cents,
            'price_label' => self::moneyLabel((int) $course->price_cents),
            'currency' => 'EGP',
            'enrollments_count' => $enrollments->count(),
            'paid_count' => $enrollments
                ->filter(fn (Enrollment $enrollment) => $enrollment->paid_at !== null && $enrollment->amount_paid_cents > 0)
                ->count(),
            'pending_count' => $enrollments
                ->where('status', EnrollmentStatus::PendingPayment)
                ->count(),
            'revenue_cents' => $revenueCents,
            'revenue_label' => self::moneyLabel($revenueCents),
            'enrollments' => $enrollments
                ->map(fn (Enrollment $enrollment) => self::enrollmentArray($enrollment, $course))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function enrollmentArray(Enrollment $enrollment, Course $course): array
    {
        return [
            'id' => $enrollment->id,
            'student_id' => $enrollment->user_id,
            'student_name' => $enrollment->user?->name ?? __('admin.finances.unknown_learner'),
            'student_email' => $enrollment->user?->email,
            'course_name' => $course->title,
            'status' => $enrollment->status->value,
            'status_label' => $enrollment->status->label(),
            'is_paid' => $enrollment->paid_at !== null && $enrollment->amount_paid_cents > 0,
            'amount_paid_cents' => $enrollment->amount_paid_cents,
            'amount_paid_label' => self::moneyLabel((int) $enrollment->amount_paid_cents),
            'currency' => 'EGP',
            'payment_reference' => $enrollment->payment_reference,
            'enrolled_at' => $enrollment->created_at?->toIso8601String(),
            'enrolled_at_human' => $enrollment->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
            'paid_at' => $enrollment->paid_at?->toIso8601String(),
            'paid_at_human' => $enrollment->paid_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $courses
     * @return array{courses_count: int, enrollments_count: int, paid_count: int, pending_count: int, revenue_cents: int, revenue_label: string, currency: string}
     */
    protected static function summary(array $courses): array
    {
        $collection = collect($courses);
        $revenueCents = (int) $collection->sum('revenue_cents');

        return [
            'courses_count' => $collection->count(),
            'enrollments_count' => (int) $collection->sum('enrollments_count'),
            'paid_count' => (int) $collection->sum('paid_count'),
            'pending_count' => (int) $collection->sum('pending_count'),
            'revenue_cents' => $revenueCents,
            'revenue_label' => self::moneyLabel($revenueCents),
            'currency' => 'EGP',
        ];
    }

    /**
     * Finances always display Egyptian pounds (جنيه مصري).
     */
    protected static function moneyLabel(int $cents): string
    {
        $amount = number_format($cents / 100, 2);

        if (app()->getLocale() === 'ar') {
            return $amount.' '.__('admin.finances.currency_symbol');
        }

        return __('admin.finances.currency_code').' '.$amount;
    }
}
