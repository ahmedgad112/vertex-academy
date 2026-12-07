<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCourseUnenrollTest extends TestCase
{
    use RefreshDatabase;

    private function enrolledStudent(Course $course, Batch $batch, string $name): User
    {
        $student = User::factory()->student()->create(['name' => $name]);

        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => $batch->id]);
        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Active,
        ]);

        return $student;
    }

    public function test_admin_can_remove_an_enrolled_learner_from_the_course(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);
        $student = $this->enrolledStudent($course, $batch, 'Alice Example');

        Certificate::factory()->create([
            'user_id' => $student->id,
            'batch_id' => $batch->id,
            'course_id' => $course->id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.courses.show', $course))
            ->delete(route('admin.courses.unenroll', [$course, $student]))
            ->assertRedirect(route('admin.courses.show', $course))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);
        $this->assertDatabaseMissing('certificates', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'name' => 'Alice Example',
        ]);
    }

    public function test_removing_a_learner_who_is_not_enrolled_fails_validation(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $outsider = User::factory()->student()->create();

        $this->actingAs($admin)
            ->from(route('admin.courses.show', $course))
            ->delete(route('admin.courses.unenroll', [$course, $outsider]))
            ->assertRedirect(route('admin.courses.show', $course))
            ->assertSessionHasErrors('user_id');
    }

    public function test_instructor_cannot_remove_enrolled_learners_via_admin_endpoint(): void
    {
        $instructor = User::factory()->instructor()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);
        $student = $this->enrolledStudent($course, $batch, 'Alice Example');

        $this->actingAs($instructor)
            ->delete(route('admin.courses.unenroll', [$course, $student]))
            ->assertRedirect(route('instructor.dashboard'));

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }
}
