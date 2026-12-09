<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityAction;
use App\Enums\CourseStatus;
use App\Models\ActivityLog;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogBackfillTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_log_page_backfills_existing_history_when_empty(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['name' => 'Past Student']);
        $course = Course::factory()->create([
            'title' => 'Past Course',
            'status' => CourseStatus::Published,
            'instructor_id' => $admin->id,
        ]);

        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        Certificate::factory()->published()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        $this->assertSame(0, ActivityLog::query()->count());

        $this->actingAs($admin)
            ->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/ActivityLogs/Index')
                ->has('logs')
                ->where('logs.data', fn ($logs) => count($logs) >= 3));

        $this->assertTrue(
            ActivityLog::query()->where('action', ActivityAction::CourseCreated->value)->exists(),
        );
        $this->assertTrue(
            ActivityLog::query()->where('action', ActivityAction::EnrollmentCreated->value)->exists(),
        );
        $this->assertTrue(
            ActivityLog::query()->where('action', ActivityAction::CertificatesPublished->value)->exists(),
        );

        $this->assertTrue(
            ActivityLog::query()->whereNull('ip_address')->exists(),
        );
        $this->assertSame(
            0,
            ActivityLog::query()->whereNotNull('ip_address')->count(),
        );

        $this->actingAs($admin)
            ->withSession(['locale' => 'en'])
            ->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('logs.data.0.ip_address', 'Unknown'));
    }
}
