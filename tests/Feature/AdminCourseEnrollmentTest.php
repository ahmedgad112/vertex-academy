<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCourseEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_enroll_student_directly_into_course(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['price_cents' => 15000]);
        $batch = Batch::factory()->create(['course_id' => $course->id, 'number' => 1]);
        $student = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post(route('admin.courses.enroll', $course), [
                'user_id' => $student->id,
                'batch_id' => $batch->id,
            ])
            ->assertRedirect();

        $enrollment = Enrollment::query()
            ->where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->first();

        $this->assertNotNull($enrollment);
        $this->assertSame(EnrollmentStatus::Active, $enrollment->status);
        $this->assertNotNull($enrollment->unlocked_at);
        $this->assertSame(15000, $enrollment->amount_paid_cents);
        $this->assertStringStartsWith('ADMIN-', (string) $enrollment->payment_reference);
        $this->assertSame($batch->id, $student->fresh()->studentProfile?->batch_id);
    }

    public function test_admin_cannot_enroll_non_student(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $instructor = User::factory()->instructor()->create();

        $this->actingAs($admin)
            ->from(route('admin.courses.show', $course))
            ->post(route('admin.courses.enroll', $course), [
                'user_id' => $instructor->id,
            ])
            ->assertRedirect(route('admin.courses.show', $course))
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseMissing('enrollments', [
            'user_id' => $instructor->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_course_show_lists_available_students_for_enrollment(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $available = User::factory()->student()->create(['name' => 'Available Student']);
        $enrolled = User::factory()->student()->create(['name' => 'Already Enrolled']);

        Enrollment::factory()->create([
            'user_id' => $enrolled->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Active,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.courses.show', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Courses/Show')
                ->has('availableStudents', 1)
                ->where('availableStudents.0.id', $available->id)
                ->where('availableStudents.0.name', 'Available Student'));
    }

    public function test_instructor_cannot_use_admin_enroll_endpoint(): void
    {
        $instructor = User::factory()->instructor()->create();
        $course = Course::factory()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($instructor)
            ->post(route('admin.courses.enroll', $course), [
                'user_id' => $student->id,
            ])
            ->assertRedirect(route('instructor.dashboard'));

        $this->assertDatabaseMissing('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);
        $this->assertSame(UserRole::Instructor, $instructor->roleBase());
    }
}
