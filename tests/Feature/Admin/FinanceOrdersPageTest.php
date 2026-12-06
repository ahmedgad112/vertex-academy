<?php

namespace Tests\Feature\Admin;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class FinanceOrdersPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_finances_page_and_see_paid_course_enrollments(): void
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
            'currency' => 'USD',
            'payment_reference' => 'PAY-123456',
            'created_at' => now()->subDay(),
        ]);

        Enrollment::factory()->pendingPayment()->create([
            'user_id' => $pendingStudent->id,
            'course_id' => $paidCourse->id,
            'currency' => 'USD',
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
                ->where('summary.courses_count', 1)
                ->where('summary.enrollments_count', 2)
                ->where('summary.paid_count', 1)
                ->where('summary.pending_count', 1)
                ->where('summary.revenue_cents', 15000)
                ->where('summary.currency', 'EGP')
                ->where('summary.revenue_label', 'EGP 150.00')
                ->has('courses', 1)
                ->where('courses.0.title', 'Advanced Lab Safety')
                ->where('courses.0.revenue_cents', 15000)
                ->where('courses.0.currency', 'EGP')
                ->where('courses.0.revenue_label', 'EGP 150.00')
                ->has('courses.0.enrollments', 2)
                ->has('courseOptions', 1)
                ->where('courses.0.enrollments', function ($enrollments) {
                    $items = $enrollments instanceof Collection ? $enrollments->values() : array_values((array) $enrollments);
                    $names = collect($items)->pluck('student_name')->all();

                    return in_array('Paid Student', $names, true)
                        && in_array('Pending Student', $names, true)
                        && collect($items)->contains(fn ($row) => ($row['payment_reference'] ?? null) === 'PAY-123456'
                            && ($row['amount_paid_cents'] ?? null) === 15000
                            && ($row['course_name'] ?? null) === 'Advanced Lab Safety'
                            && ! empty($row['enrolled_at_human']));
                })
                ->where('translations', function ($translations) {
                    $items = $translations instanceof Collection ? $translations->all() : (array) $translations;

                    return ($items['admin.finances.title'] ?? null) === 'Course finances'
                        && ($items['portal.finances'] ?? null) === 'Finances'
                        && ($items['admin.finances.filter.learner'] ?? null) === 'Learner name'
                        && ($items['admin.finances.currency_code'] ?? null) === 'EGP'
                        && ($items['admin.finances.currency_symbol'] ?? null) === 'EGP'
                        && ($items['admin.finances.currency_name'] ?? null) === 'Egyptian pound';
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
                        && ($items['admin.finances.currency_name'] ?? null) === 'جنيه مصري';
                }));
    }

    public function test_finances_page_can_filter_pending_payment_enrollments(): void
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
            ->get(route('admin.finances.index', ['status' => EnrollmentStatus::PendingPayment->value]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Finances/Index')
                ->where('filters.status', EnrollmentStatus::PendingPayment->value)
                ->has('courses', 1)
                ->has('courses.0.enrollments', 1)
                ->where('courses.0.enrollments.0.student_name', 'Only Pending')
                ->where('courses.0.enrollments.0.status', EnrollmentStatus::PendingPayment->value));
    }

    public function test_finances_page_can_filter_by_course_student_and_id(): void
    {
        $admin = User::factory()->admin()->create();

        $alpha = Course::factory()->paid()->create(['title' => 'Alpha Course']);
        $beta = Course::factory()->paid()->create(['title' => 'Beta Course']);

        $sara = User::factory()->student()->create(['name' => 'Sara Ahmed']);
        $omar = User::factory()->student()->create(['name' => 'Omar Hassan']);

        $saraEnrollment = Enrollment::factory()->paid(12000)->create([
            'user_id' => $sara->id,
            'course_id' => $alpha->id,
        ]);
        Enrollment::factory()->paid(8000)->create([
            'user_id' => $omar->id,
            'course_id' => $alpha->id,
        ]);
        Enrollment::factory()->paid(5000)->create([
            'user_id' => $sara->id,
            'course_id' => $beta->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.finances.index', ['course_id' => $alpha->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Finances/Index')
                ->where('filters.course_id', $alpha->id)
                ->has('courses', 1)
                ->where('courses.0.title', 'Alpha Course')
                ->has('courses.0.enrollments', 2));

        $this->actingAs($admin)
            ->get(route('admin.finances.index', ['student' => 'Sara']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.student', 'Sara')
                ->has('courses', 2)
                ->where('courses', function ($courses) {
                    $items = $courses instanceof Collection ? $courses->values() : array_values((array) $courses);

                    foreach ($items as $course) {
                        $enrollments = collect($course['enrollments'] ?? []);
                        if ($enrollments->isEmpty() || $enrollments->contains(fn ($row) => ($row['student_name'] ?? '') !== 'Sara Ahmed')) {
                            return false;
                        }
                    }

                    return count($items) === 2;
                }));

        $this->actingAs($admin)
            ->get(route('admin.finances.index', ['id' => (string) $saraEnrollment->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.id', (string) $saraEnrollment->id)
                ->has('courses', 1)
                ->has('courses.0.enrollments', 1)
                ->where('courses.0.enrollments.0.id', $saraEnrollment->id)
                ->where('courses.0.enrollments.0.student_name', 'Sara Ahmed'));

        $this->actingAs($admin)
            ->get(route('admin.finances.index', ['id' => (string) $omar->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('filters.id', (string) $omar->id)
                ->has('courses', 1)
                ->has('courses.0.enrollments', 1)
                ->where('courses.0.enrollments.0.student_id', $omar->id)
                ->where('courses.0.enrollments.0.student_name', 'Omar Hassan'));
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
}
