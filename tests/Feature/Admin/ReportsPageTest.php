<?php

namespace Tests\Feature\Admin;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_reports_page_with_key_aggregates(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->learner()->create();
        $course = Course::factory()->paid()->create([
            'title' => 'Reports Course',
            'price_cents' => 20000,
        ]);
        $batch = Batch::createNext($course->id, 'Reports Batch');

        StudentProfile::query()->create([
            'user_id' => $learner->id,
            'batch_id' => $batch->id,
            'academic_id' => 'VA-2026-000901',
        ]);

        Enrollment::factory()->paid(20000)->create([
            'user_id' => $learner->id,
            'course_id' => $course->id,
            'paid_at' => now()->subDay(),
        ]);

        Certificate::factory()->create([
            'user_id' => $learner->id,
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'published_at' => now()->subHour(),
        ]);

        AttendanceRecord::factory()->create([
            'user_id' => $learner->id,
            'batch_id' => $batch->id,
            'session_date' => now()->subDays(2)->toDateString(),
            'status' => AttendanceStatus::Present,
        ]);
        AttendanceRecord::factory()->create([
            'user_id' => $learner->id,
            'batch_id' => $batch->id,
            'session_date' => now()->subDay()->toDateString(),
            'status' => AttendanceStatus::Absent,
        ]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Reports/Index')
                ->where('summary.revenue_cents', 20000)
                ->where('summary.revenue_label', 'EGP 200.00')
                ->where('summary.paid_enrollments', 1)
                ->where('summary.learners_total', 1)
                ->where('summary.certificates_published', 1)
                ->where('attendance.present', 1)
                ->where('attendance.absent', 1)
                ->where('attendance.attended', 1)
                ->where('certificates.published', 1)
                ->has('learnersPerBatch')
                ->has('enrollmentsPerCourse')
                ->where('translations', function ($translations) {
                    $items = is_array($translations) ? $translations : $translations->all();

                    return ($items['admin.reports.title'] ?? null) === 'Reports'
                        && ($items['portal.section.reports'] ?? null) === 'Reports'
                        && ($items['portal.reports'] ?? null) === 'Reports';
                }));
    }

    public function test_reports_page_filters_by_batch_and_course(): void
    {
        $admin = User::factory()->admin()->create();
        $matchLearner = User::factory()->learner()->create();
        $otherLearner = User::factory()->learner()->create();

        $matchCourse = Course::factory()->paid()->create(['title' => 'Match Course']);
        $otherCourse = Course::factory()->paid()->create(['title' => 'Other Course']);
        $matchBatch = Batch::createNext($matchCourse->id, 'Match Batch');
        $otherBatch = Batch::createNext($otherCourse->id, 'Other Batch');

        StudentProfile::query()->create([
            'user_id' => $matchLearner->id,
            'batch_id' => $matchBatch->id,
            'academic_id' => 'VA-2026-000902',
        ]);
        StudentProfile::query()->create([
            'user_id' => $otherLearner->id,
            'batch_id' => $otherBatch->id,
            'academic_id' => 'VA-2026-000903',
        ]);

        Enrollment::factory()->paid(5000)->create([
            'user_id' => $matchLearner->id,
            'course_id' => $matchCourse->id,
            'paid_at' => now(),
        ]);
        Enrollment::factory()->paid(9000)->create([
            'user_id' => $otherLearner->id,
            'course_id' => $otherCourse->id,
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'batch_id' => $matchBatch->id,
                'course_id' => $matchCourse->id,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Reports/Index')
                ->where('filters.batch_id', $matchBatch->id)
                ->where('filters.course_id', $matchCourse->id)
                ->where('summary.revenue_cents', 5000)
                ->where('summary.paid_enrollments', 1)
                ->where('summary.learners_total', 1));
    }

    public function test_admin_can_open_attendance_detail_page(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->learner()->create();
        $course = Course::factory()->paid()->create(['title' => 'Detail Course']);
        $batch = Batch::createNext($course->id, 'Detail Batch');

        StudentProfile::query()->create([
            'user_id' => $learner->id,
            'batch_id' => $batch->id,
            'academic_id' => 'VA-2026-001001',
        ]);

        AttendanceRecord::factory()->create([
            'user_id' => $learner->id,
            'batch_id' => $batch->id,
            'session_date' => now()->subDay()->toDateString(),
            'status' => AttendanceStatus::Present,
        ]);
        AttendanceRecord::factory()->create([
            'user_id' => $learner->id,
            'batch_id' => $batch->id,
            'session_date' => now()->toDateString(),
            'status' => AttendanceStatus::Absent,
        ]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.reports.show', ['section' => 'attendance', 'status' => 'present']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Reports/Detail')
                ->where('section', 'attendance')
                ->where('meta.count', 1)
                ->where('rows.0.learner_name', $learner->name)
                ->where('rows.0.batch_name', 'Detail Batch'));
    }

    public function test_admin_can_open_revenue_detail_page(): void
    {
        $admin = User::factory()->admin()->create();
        $learner = User::factory()->learner()->create();
        $course = Course::factory()->paid()->create(['price_cents' => 15000]);
        $batch = Batch::createNext($course->id, 'Revenue Batch');

        StudentProfile::query()->create([
            'user_id' => $learner->id,
            'batch_id' => $batch->id,
            'academic_id' => 'VA-2026-001002',
        ]);

        Enrollment::factory()->paid(15000)->create([
            'user_id' => $learner->id,
            'course_id' => $course->id,
            'paid_at' => now()->subDay(),
        ]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.reports.show', ['section' => 'revenue']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Reports/Detail')
                ->where('section', 'revenue')
                ->where('meta.count', 1)
                ->where('rows.0.learner_name', $learner->name)
                ->where('rows.0.amount_paid_label', 'EGP 150.00'));
    }

    public function test_unknown_section_returns_404(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.reports.show', ['section' => 'nonexistent-section']))
            ->assertNotFound();
    }

    public function test_guests_and_students_cannot_open_reports_page(): void
    {
        $this->get(route('admin.reports.index'))
            ->assertRedirect(route('admin.login'));

        $this->get(route('admin.reports.show', ['section' => 'attendance']))
            ->assertRedirect(route('admin.login'));

        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('admin.reports.index'))
            ->assertRedirect();

        $this->actingAs($student)
            ->get(route('admin.reports.show', ['section' => 'attendance']))
            ->assertRedirect();
    }
}
