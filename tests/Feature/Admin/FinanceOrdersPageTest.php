<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityAction;
use App\Enums\EnrollmentStatus;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class FinanceOrdersPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_course_list_landing_without_enrollment_rows(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['name' => 'Paid Student']);
        $pendingStudent = User::factory()->student()->create(['name' => 'Pending Student']);

        $paidCourse = Course::factory()->paid()->create([
            'title' => 'Advanced Lab Safety',
            'price_cents' => 15000,
        ]);
        $freeCourse = Course::factory()->free()->create([
            'title' => 'Free Intro Webinar',
        ]);

        Enrollment::factory()->paid(15000)->create([
            'user_id' => $student->id,
            'course_id' => $paidCourse->id,
            'currency' => 'EGP',
            'payment_reference' => 'PAY-123456',
        ]);

        Enrollment::factory()->pendingPayment()->create([
            'user_id' => $pendingStudent->id,
            'course_id' => $paidCourse->id,
            'currency' => 'EGP',
        ]);

        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $freeCourse->id,
            'status' => EnrollmentStatus::Active,
            'amount_paid_cents' => 0,
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.finances.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Finances/Index')
                ->where('view', 'landing')
                ->where('selectedCourse', null)
                ->where('summary.courses_count', 1)
                ->where('summary.courses_with_paid_count', 1)
                ->where('summary.enrollments_count', 2)
                ->where('summary.paid_count', 1)
                ->where('summary.unpaid_count', 1)
                ->where('summary.revenue_cents', 15000)
                ->where('summary.currency', 'EGP')
                ->where('summary.revenue_label', 'EGP 150.00')
                ->has('courses', 1)
                ->where('courses.0.title', 'Advanced Lab Safety')
                ->where('courses.0.paid_count', 1)
                ->where('courses.0.unpaid_count', 1)
                ->missing('courses.0.enrollments')
                ->has('courseOptions', 1)
                ->where('translations', function ($translations) {
                    $items = $translations instanceof Collection ? $translations->all() : (array) $translations;

                    return ($items['admin.finances.title'] ?? null) === 'Course finances'
                        && ($items['admin.finances.summary.paid'] ?? null) === 'Paid enrollments'
                        && ($items['admin.finances.summary.unpaid'] ?? null) === 'Unpaid enrollments'
                        && ($items['admin.finances.summary.courses_with_paid'] ?? null) === 'Courses with payments'
                        && ($items['admin.finances.currency_code'] ?? null) === 'EGP';
                }));
    }

    public function test_admin_can_open_course_detail_with_enrollment_rows(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['name' => 'Paid Student']);
        $pendingStudent = User::factory()->student()->create(['name' => 'Pending Student']);
        $course = Course::factory()->paid()->create([
            'title' => 'Advanced Lab Safety',
            'price_cents' => 15000,
        ]);

        Enrollment::factory()->paid(15000)->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'payment_reference' => 'PAY-123456',
        ]);
        Enrollment::factory()->pendingPayment()->create([
            'user_id' => $pendingStudent->id,
            'course_id' => $course->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.finances.index', ['course_id' => $course->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Finances/Index')
                ->where('view', 'detail')
                ->where('filters.course_id', $course->id)
                ->where('selectedCourse.title', 'Advanced Lab Safety')
                ->has('selectedCourse.enrollments', 2)
                ->where('selectedCourse.enrollments', function ($enrollments) {
                    $items = $enrollments instanceof Collection ? $enrollments->values() : array_values((array) $enrollments);
                    $names = collect($items)->pluck('student_name')->all();

                    return in_array('Paid Student', $names, true)
                        && in_array('Pending Student', $names, true)
                        && collect($items)->contains(fn ($row) => ($row['payment_reference'] ?? null) === 'PAY-123456'
                            && ($row['is_paid'] ?? false) === true
                            && ($row['can_revoke_paid'] ?? false) === true)
                        && collect($items)->contains(fn ($row) => ($row['student_name'] ?? null) === 'Pending Student'
                            && ($row['can_mark_paid'] ?? false) === true);
                }));
    }

    public function test_finances_page_formats_revenue_in_egyptian_pounds_for_arabic(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->paid()->create(['price_cents' => 15000]);

        Enrollment::factory()->paid(15000)->create([
            'user_id' => User::factory()->student(),
            'course_id' => $course->id,
        ]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get(route('admin.finances.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Finances/Index')
                ->where('summary.currency', 'EGP')
                ->where('summary.revenue_label', '150.00 ج.م')
                ->where('courses.0.revenue_label', '150.00 ج.م')
                ->where('translations', function ($translations) {
                    $items = $translations instanceof Collection ? $translations->all() : (array) $translations;

                    return ($items['admin.finances.currency_symbol'] ?? null) === 'ج.م'
                        && ($items['admin.finances.currency_name'] ?? null) === 'جنيه مصري'
                        && ($items['admin.finances.revoke_paid.action'] ?? null) === 'إلغاء الدفع';
                }));
    }

    public function test_course_detail_can_filter_pending_payment_enrollments(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->paid()->create(['title' => 'Filter Course']);

        Enrollment::factory()->paid(9900)->create([
            'user_id' => User::factory()->student(),
            'course_id' => $course->id,
        ]);
        Enrollment::factory()->pendingPayment()->create([
            'user_id' => User::factory()->student()->create(['name' => 'Only Pending']),
            'course_id' => $course->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.finances.index', [
                'course_id' => $course->id,
                'status' => EnrollmentStatus::PendingPayment->value,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('view', 'detail')
                ->where('filters.status', EnrollmentStatus::PendingPayment->value)
                ->has('selectedCourse.enrollments', 1)
                ->where('selectedCourse.enrollments.0.student_name', 'Only Pending')
                ->where('selectedCourse.enrollments.0.status', EnrollmentStatus::PendingPayment->value));
    }

    public function test_course_detail_can_filter_by_student_and_id(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->paid()->create(['title' => 'Alpha Course']);

        $sara = User::factory()->student()->create(['name' => 'Sara Ahmed']);
        $omar = User::factory()->student()->create(['name' => 'Omar Hassan']);

        $saraEnrollment = Enrollment::factory()->paid(12000)->create([
            'user_id' => $sara->id,
            'course_id' => $course->id,
        ]);
        Enrollment::factory()->paid(8000)->create([
            'user_id' => $omar->id,
            'course_id' => $course->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.finances.index', [
                'course_id' => $course->id,
                'student' => 'Sara',
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.student', 'Sara')
                ->has('selectedCourse.enrollments', 1)
                ->where('selectedCourse.enrollments.0.student_name', 'Sara Ahmed'));

        $this->actingAs($admin)
            ->get(route('admin.finances.index', [
                'course_id' => $course->id,
                'id' => (string) $saraEnrollment->id,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('selectedCourse.enrollments', 1)
                ->where('selectedCourse.enrollments.0.id', $saraEnrollment->id));

        $this->actingAs($admin)
            ->get(route('admin.finances.index', [
                'course_id' => $course->id,
                'id' => (string) $omar->id,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('selectedCourse.enrollments', 1)
                ->where('selectedCourse.enrollments.0.student_id', $omar->id)
                ->where('selectedCourse.enrollments.0.student_name', 'Omar Hassan'));
    }

    public function test_guests_and_students_cannot_open_finances_page(): void
    {
        $this->get(route('admin.finances.index'))
            ->assertRedirect(route('admin.login'));

        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('admin.finances.index'))
            ->assertRedirect();
    }

    public function test_admin_can_manually_mark_and_revoke_enrollment_payment_from_finances(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->student()->create(['name' => 'Imported Learner']);
        $course = Course::factory()->paid()->create([
            'title' => 'ISO Short Course',
            'price_cents' => 150000,
        ]);

        $enrollment = Enrollment::factory()->create([
            'user_id' => $learner->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Completed,
            'amount_paid_cents' => 0,
            'paid_at' => null,
            'payment_reference' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.finances.index', ['course_id' => $course->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('selectedCourse.enrollments.0.can_mark_paid', true)
                ->where('selectedCourse.enrollments.0.is_paid', false));

        $this->actingAs($admin)
            ->post(route('admin.enrollments.mark-paid', $enrollment), [
                'amount' => 1500,
                'paid_at' => '2026-12-01 10:30:00',
                'payment_reference' => 'CASH-ISO-1',
            ])
            ->assertRedirect();

        $enrollment->refresh();
        $this->assertSame(150000, $enrollment->amount_paid_cents);
        $this->assertNotNull($enrollment->paid_at);

        $this->actingAs($admin)
            ->post(route('admin.enrollments.revoke-paid', $enrollment), [
                'note' => 'added honor',
            ])
            ->assertRedirect();

        $enrollment->refresh();
        $this->assertSame(0, $enrollment->amount_paid_cents);
        $this->assertNull($enrollment->paid_at);
        $this->assertSame('added honor', $enrollment->payment_revocation_note);
        $this->assertNotNull($enrollment->payment_revoked_at);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::EnrollmentPaymentMarked->value,
            'target_key' => (string) $enrollment->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::EnrollmentPaymentRevoked->value,
            'target_key' => (string) $enrollment->id,
        ]);

        $revokeLog = ActivityLog::query()
            ->where('action', ActivityAction::EnrollmentPaymentRevoked->value)
            ->where('target_key', (string) $enrollment->id)
            ->first();

        $this->assertNotNull($revokeLog);
        $this->assertSame('added honor', $revokeLog->properties['note'] ?? null);

        $this->actingAs($admin)
            ->post(route('admin.enrollments.revoke-paid', $enrollment), [
                'note' => '',
            ])
            ->assertSessionHasErrors('note');
    }

    public function test_admin_can_bulk_mark_and_bulk_revoke_course_enrollments(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->paid()->create([
            'title' => 'Bulk Pay Course',
            'price_cents' => 20000,
        ]);

        $first = Enrollment::factory()->create([
            'user_id' => User::factory()->student()->create(['name' => 'Bulk One'])->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Completed,
            'amount_paid_cents' => 0,
            'paid_at' => null,
        ]);
        $second = Enrollment::factory()->create([
            'user_id' => User::factory()->student()->create(['name' => 'Bulk Two'])->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Completed,
            'amount_paid_cents' => 0,
            'paid_at' => null,
        ]);
        $alreadyPaid = Enrollment::factory()->paid(20000)->create([
            'user_id' => User::factory()->student()->create(['name' => 'Already Paid'])->id,
            'course_id' => $course->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.enrollments.mark-paid-bulk', $course), [
                'enrollment_ids' => [$first->id, $second->id, $alreadyPaid->id],
                'amount' => 200,
                'paid_at' => '2026-12-02 09:00:00',
                'payment_reference' => 'BULK-REF',
            ])
            ->assertRedirect();

        $first->refresh();
        $second->refresh();
        $alreadyPaid->refresh();

        $this->assertSame(20000, $first->amount_paid_cents);
        $this->assertSame(20000, $second->amount_paid_cents);
        $this->assertSame('BULK-REF', $first->payment_reference);
        $this->assertSame('BULK-REF', $second->payment_reference);
        $this->assertNotNull($first->paid_at);
        $this->assertNotNull($second->paid_at);

        $this->assertSame(
            2,
            ActivityLog::query()
                ->where('action', ActivityAction::EnrollmentPaymentMarked->value)
                ->whereIn('target_key', [(string) $first->id, (string) $second->id])
                ->count(),
        );

        $this->actingAs($admin)
            ->post(route('admin.enrollments.revoke-paid-bulk', $course), [
                'enrollment_ids' => [$first->id, $second->id],
                'note' => 'bulk refund',
            ])
            ->assertRedirect();

        $first->refresh();
        $second->refresh();

        $this->assertSame(0, $first->amount_paid_cents);
        $this->assertSame(0, $second->amount_paid_cents);
        $this->assertNull($first->paid_at);
        $this->assertNull($second->paid_at);
        $this->assertSame('bulk refund', $first->payment_revocation_note);
        $this->assertSame('bulk refund', $second->payment_revocation_note);

        $this->assertSame(
            2,
            ActivityLog::query()
                ->where('action', ActivityAction::EnrollmentPaymentRevoked->value)
                ->whereIn('target_key', [(string) $first->id, (string) $second->id])
                ->count(),
        );

        $this->actingAs($admin)
            ->post(route('admin.enrollments.revoke-paid-bulk', $course), [
                'enrollment_ids' => [$first->id],
                'note' => '',
            ])
            ->assertSessionHasErrors('note');
    }
}
