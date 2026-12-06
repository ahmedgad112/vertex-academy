<?php

namespace App\Support;

use App\Enums\CourseType;
use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Support\Collection;

class FinanceOrdersPresenter
{
    /**
     * Paid / short courses finance overview and optional course detail.
     *
     * @param  array{course_id?: int|null, student?: string|null, id?: string|null, status?: string|null}  $filters
     * @return array{
     *     view: 'landing'|'detail',
     *     courses: list<array<string, mixed>>,
     *     selected_course: array<string, mixed>|null,
     *     summary: array<string, mixed>,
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

        $allCourses = Course::query()
            ->where('type', '!=', CourseType::Free)
            ->with(['enrollments' => fn ($query) => $query->with('user:id,name,email')->latest('id')])
            ->orderBy('title')
            ->get();

        $courseOptions = $allCourses
            ->map(fn (Course $course) => [
                'id' => $course->id,
                'title' => $course->title,
            ])
            ->values()
            ->all();

        $courseCards = $allCourses
            ->map(fn (Course $course) => self::courseCard($course))
            ->values()
            ->all();

        $selectedCourse = null;

        if ($courseId !== null && $courseId > 0) {
            $course = $allCourses->firstWhere('id', $courseId);

            if ($course !== null) {
                $enrollments = self::filteredEnrollments(
                    $course->enrollments,
                    $student,
                    $id,
                    $statusFilter,
                );

                $selectedCourse = self::courseDetail($course, $enrollments);
            }
        }

        return [
            'view' => $selectedCourse !== null ? 'detail' : 'landing',
            'courses' => $courseCards,
            'selected_course' => $selectedCourse,
            'summary' => self::summary($courseCards),
            'course_options' => $courseOptions,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function courseCard(Course $course): array
    {
        $enrollments = $course->enrollments;
        $paidCount = $enrollments
            ->filter(fn (Enrollment $enrollment) => self::isPaid($enrollment))
            ->count();
        $unpaidCount = $enrollments
            ->filter(fn (Enrollment $enrollment) => ! self::isPaid($enrollment) && $enrollment->status !== EnrollmentStatus::Cancelled)
            ->count();
        $revenueCents = (int) $enrollments
            ->filter(fn (Enrollment $enrollment) => self::isPaid($enrollment))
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
            'paid_count' => $paidCount,
            'unpaid_count' => $unpaidCount,
            'pending_count' => $enrollments
                ->where('status', EnrollmentStatus::PendingPayment)
                ->count(),
            'revenue_cents' => $revenueCents,
            'revenue_label' => self::moneyLabel($revenueCents),
            'has_paid_enrollments' => $paidCount > 0,
        ];
    }

    /**
     * @param  Collection<int, Enrollment>  $enrollments
     * @return array<string, mixed>
     */
    protected static function courseDetail(Course $course, Collection $enrollments): array
    {
        $card = self::courseCard($course);

        return [
            ...$card,
            'enrollments' => $enrollments
                ->map(fn (Enrollment $enrollment) => self::enrollmentArray($enrollment, $course))
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  Collection<int, Enrollment>  $enrollments
     * @return Collection<int, Enrollment>
     */
    protected static function filteredEnrollments(
        Collection $enrollments,
        string $student,
        string $id,
        ?EnrollmentStatus $statusFilter,
    ): Collection {
        return $enrollments
            ->when(
                $statusFilter !== null,
                fn (Collection $rows) => $rows->filter(
                    fn (Enrollment $enrollment) => $enrollment->status === $statusFilter,
                ),
            )
            ->when(
                $student !== '',
                fn (Collection $rows) => $rows->filter(
                    fn (Enrollment $enrollment) => str_contains(
                        mb_strtolower((string) $enrollment->user?->name),
                        mb_strtolower($student),
                    ),
                ),
            )
            ->when(
                $id !== '' && ctype_digit($id),
                fn (Collection $rows) => $rows->filter(
                    fn (Enrollment $enrollment) => $enrollment->id === (int) $id
                        || $enrollment->user_id === (int) $id,
                ),
            )
            ->when(
                $id !== '' && ! ctype_digit($id),
                fn () => collect(),
            )
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    protected static function enrollmentArray(Enrollment $enrollment, Course $course): array
    {
        $isPaid = self::isPaid($enrollment);

        return [
            'id' => $enrollment->id,
            'student_id' => $enrollment->user_id,
            'student_name' => $enrollment->user?->name ?? __('admin.finances.unknown_learner'),
            'student_email' => $enrollment->user?->email,
            'course_name' => $course->title,
            'status' => $enrollment->status->value,
            'status_label' => $enrollment->status->label(),
            'is_paid' => $isPaid,
            'can_mark_paid' => ! $isPaid
                && $enrollment->status !== EnrollmentStatus::Cancelled
                && ! $course->isFree(),
            'can_revoke_paid' => $isPaid,
            'suggested_amount' => round(((int) $course->price_cents) / 100, 2),
            'amount_paid_cents' => $enrollment->amount_paid_cents,
            'amount_paid_label' => self::moneyLabel((int) $enrollment->amount_paid_cents),
            'currency' => 'EGP',
            'payment_reference' => $enrollment->payment_reference,
            'payment_revoked_at_human' => $enrollment->payment_revoked_at
                ?->timezone(config('app.timezone'))
                ->format('Y-m-d H:i'),
            'payment_revocation_note' => $enrollment->payment_revocation_note,
            'enrolled_at' => $enrollment->created_at?->toIso8601String(),
            'enrolled_at_human' => $enrollment->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
            'paid_at' => $enrollment->paid_at?->toIso8601String(),
            'paid_at_human' => $enrollment->paid_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $courses
     * @return array<string, mixed>
     */
    protected static function summary(array $courses): array
    {
        $collection = collect($courses);
        $revenueCents = (int) $collection->sum('revenue_cents');

        return [
            'courses_count' => $collection->count(),
            'courses_with_paid_count' => $collection->where('has_paid_enrollments', true)->count(),
            'enrollments_count' => (int) $collection->sum('enrollments_count'),
            'paid_count' => (int) $collection->sum('paid_count'),
            'unpaid_count' => (int) $collection->sum('unpaid_count'),
            'pending_count' => (int) $collection->sum('pending_count'),
            'revenue_cents' => $revenueCents,
            'revenue_label' => self::moneyLabel($revenueCents),
            'currency' => 'EGP',
        ];
    }

    protected static function isPaid(Enrollment $enrollment): bool
    {
        return $enrollment->paid_at !== null && (int) $enrollment->amount_paid_cents > 0;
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
