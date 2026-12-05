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

class AdminBatchStudentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_student_to_batch_and_enroll_in_all_courses(): void
    {
        $admin = User::factory()->admin()->create();
        $courseA = Course::factory()->create(['price_cents' => 12000]);
        $courseB = Course::factory()->create(['price_cents' => 8000]);
        $batch = Batch::factory()->withCourses([$courseA, $courseB])->create(['name' => 'Mixed Cohort']);
        $student = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post(route('admin.batches.students.store', $batch), [
                'user_id' => $student->id,
            ])
            ->assertRedirect();

        $this->assertSame($batch->id, $student->fresh()->studentProfile?->batch_id);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $courseA->id,
            'status' => EnrollmentStatus::Active->value,
        ]);
        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $courseB->id,
            'status' => EnrollmentStatus::Active->value,
        ]);
    }

    public function test_admin_can_move_already_enrolled_student_into_batch(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batchA = Batch::factory()->withCourses($course)->create(['name' => 'Cohort A']);
        $batchB = Batch::factory()->withCourses($course)->create(['name' => 'Cohort B']);
        $student = User::factory()->student()->create();
        $student->studentProfile()->create(['batch_id' => $batchA->id]);

        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Active,
            'unlocked_at' => now(),
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.batches.attendance', $batchB))
            ->post(route('admin.batches.students.store', $batchB), [
                'user_id' => $student->id,
            ])
            ->assertRedirect(route('admin.batches.attendance', $batchB));

        $this->assertSame($batchB->id, $student->fresh()->studentProfile?->batch_id);
    }

    public function test_cannot_add_student_already_in_batch(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::factory()->withCourses($course)->create();
        $student = User::factory()->student()->create();
        $student->studentProfile()->create(['batch_id' => $batch->id]);

        $this->actingAs($admin)
            ->from(route('admin.batches.attendance', $batch))
            ->post(route('admin.batches.students.store', $batch), [
                'user_id' => $student->id,
            ])
            ->assertRedirect(route('admin.batches.attendance', $batch))
            ->assertSessionHasErrors('user_id');
    }

    public function test_attendance_page_lists_courses_available_students_and_photos(): void
    {
        $admin = User::factory()->admin()->create();
        $courseA = Course::factory()->create(['title' => 'Alpha Course']);
        $courseB = Course::factory()->create(['title' => 'Beta Course']);
        $batch = Batch::factory()->withCourses([$courseA, $courseB])->create();
        $inBatch = User::factory()->student()->create(['name' => 'In Batch', 'photo_path' => 'profiles/in.jpg']);
        $available = User::factory()->student()->create(['name' => 'Available Student']);
        $inBatch->studentProfile()->create(['batch_id' => $batch->id]);

        $this->actingAs($admin)
            ->get(route('admin.batches.attendance', $batch))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Attendance/Show')
                ->has('students', 1)
                ->where('students.0.photo_url', asset('storage/profiles/in.jpg'))
                ->has('availableStudents', 1)
                ->where('availableStudents.0.id', $available->id)
                ->has('courses', 2));
    }

    public function test_instructor_cannot_add_student_to_batch(): void
    {
        $instructor = User::factory()->instructor()->create();
        $course = Course::factory()->create();
        $batch = Batch::factory()->withCourses($course)->create();
        $student = User::factory()->student()->create();

        $this->actingAs($instructor)
            ->post(route('admin.batches.students.store', $batch), [
                'user_id' => $student->id,
            ])
            ->assertRedirect(route('instructor.dashboard'));

        $this->assertSame(UserRole::Instructor, $instructor->roleBase());
    }
}
