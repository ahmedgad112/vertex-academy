<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityAction;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\ActivityLog;
use App\Models\AttendanceRecord;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class OverviewDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_overview_renders_stats_flow_activity_and_quick_links(): void
    {
        $admin = User::factory()->admin()->create();
        $learnerA = User::factory()->student()->create();
        $learnerB = User::factory()->student()->create();

        $course = Course::factory()->paid()->create(['price_cents' => 10000]);
        $batch = Batch::createNext($course->id, 'Overview Batch');

        Enrollment::factory()->paid(10000)->create([
            'user_id' => $learnerA->id,
            'course_id' => $course->id,
        ]);
        Enrollment::factory()->create([
            'user_id' => $learnerB->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Completed,
            'amount_paid_cents' => 0,
            'paid_at' => null,
        ]);

        Certificate::factory()->create([
            'user_id' => $learnerA->id,
            'course_id' => $course->id,
            'batch_id' => $batch->id,
        ]);

        AttendanceRecord::factory()->create([
            'user_id' => $learnerA->id,
            'batch_id' => $batch->id,
            'status' => AttendanceStatus::Present,
        ]);
        AttendanceRecord::factory()->create([
            'user_id' => $learnerB->id,
            'batch_id' => $batch->id,
            'status' => AttendanceStatus::Absent,
        ]);

        ActivityLog::factory()->create([
            'user_id' => $admin->id,
            'action' => ActivityAction::EnrollmentPaymentMarked,
            'target_label' => 'Overview payment',
        ]);

        $batchesCount = Batch::query()->count();
        $certificatesCount = Certificate::query()->count();

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard')
                ->where('stats.learners', 2)
                ->where('stats.courses', 1)
                ->where('stats.batches', $batchesCount)
                ->where('stats.enrollments', 2)
                ->where('stats.paid_enrollments', 1)
                ->where('stats.revenue_cents', 10000)
                ->where('stats.revenue_label', 'EGP 100.00')
                ->where('stats.certificates', $certificatesCount)
                ->where('stats.attendance_total', 2)
                ->where('stats.attendance_attended', 1)
                ->where('stats.attendance_rate', 50)
                ->where('stats.attendance_rate_label', '50%')
                ->has('flow', 6)
                ->where('flow.0.key', 'courses')
                ->where('flow.0.count', 1)
                ->where('flow.1.key', 'batches')
                ->where('flow.1.count', $batchesCount)
                ->where('flow.2.key', 'learners')
                ->where('flow.2.count', 2)
                ->where('flow.3.key', 'enrollments')
                ->where('flow.3.count', 2)
                ->where('flow.4.key', 'payments')
                ->where('flow.4.count', 1)
                ->where('flow.5.key', 'certificates')
                ->where('flow.5.count', $certificatesCount)
                ->has('recentActivity', 1)
                ->has('recentEnrollments', 2)
                ->has('site', fn ($site) => $site->hasAll(['published', 'hidden', 'faq', 'href']))
                ->where('recentActivity.0.target_label', 'Overview payment')
                ->has('quickLinks', 7)
                ->where('quickLinks', function ($links) {
                    $items = $links instanceof Collection ? $links->values() : array_values((array) $links);
                    $keys = collect($items)->pluck('key')->all();

                    return $keys === ['finances', 'learners', 'courses', 'certificates', 'reports', 'batches', 'site']
                        && collect($items)->every(fn ($link) => filled($link['href'] ?? null) && filled($link['label'] ?? null));
                })
                ->where('translations', function ($translations) {
                    $items = $translations instanceof Collection ? $translations->all() : (array) $translations;

                    return ($items['admin.overview.title'] ?? null) === 'Academy overview'
                        && ($items['portal.overview'] ?? null) === 'Overview'
                        && ($items['admin.overview.flow_title'] ?? null) === 'Academy flow'
                        && ($items['admin.overview.stats.revenue'] ?? null) === 'Total revenue (EGP)';
                }));
    }

    public function test_overview_arabic_labels_and_revenue_format(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->paid()->create(['price_cents' => 15000]);
        Enrollment::factory()->paid(15000)->create([
            'user_id' => User::factory()->student(),
            'course_id' => $course->id,
        ]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('stats.revenue_label', '150.00 ج.م')
                ->where('translations', function ($translations) {
                    $items = $translations instanceof Collection ? $translations->all() : (array) $translations;

                    return ($items['admin.overview.title'] ?? null) === 'نظرة عامة على الأكاديمية'
                        && ($items['portal.overview'] ?? null) === 'نظرة عامة'
                        && ($items['admin.overview.flow.payments'] ?? null) === 'المدفوعات';
                }));
    }

    public function test_guests_cannot_open_overview_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }
}
