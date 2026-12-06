<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityAction;
use App\Enums\CourseStatus;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrollmentActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_course_enrollment_is_logged(): void
    {
        $student = User::factory()->student()->create(['name' => 'Enrolling Student']);
        $course = Course::factory()->create([
            'title' => 'Enrollment Course',
            'status' => CourseStatus::Published,
            'price_cents' => 0,
        ]);

        $this->actingAs($student)
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.23'])
            ->post(route('student.courses.enroll', $course))
            ->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $student->id,
            'action' => ActivityAction::EnrollmentCreated->value,
            'target_type' => 'course',
            'target_key' => (string) $course->id,
            'target_label' => 'Enrolling Student · Enrollment Course',
            'ip_address' => '198.51.100.23',
        ]);
    }

    public function test_admin_course_enrollment_is_logged(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Enroller']);
        $student = User::factory()->student()->create(['name' => 'Batch Student']);
        $course = Course::factory()->create([
            'title' => 'Admin Enroll Course',
            'status' => CourseStatus::Published,
            'price_cents' => 0,
        ]);

        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => '192.0.2.55'])
            ->post(route('admin.courses.enroll', $course), [
                'user_id' => $student->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => ActivityAction::EnrollmentCreated->value,
            'target_key' => (string) $course->id,
            'ip_address' => '192.0.2.55',
        ]);

        $this->assertTrue(
            ActivityLog::query()
                ->where('action', ActivityAction::EnrollmentCreated->value)
                ->where('target_label', 'Batch Student · Admin Enroll Course')
                ->exists(),
        );
    }
}
