<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarkBatchProgressCompleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_marks_batch_enrollments_as_completed_at_full_progress(): void
    {
        $course = Course::factory()->create([
            'title' => 'Comprehensive Accreditation Program - ISO 15189',
            'slug' => 'comprehensive-accreditation-program-iso-15189',
        ]);
        $batch = Batch::factory()->create([
            'course_id' => $course->id,
            'number' => 1,
            'name' => 'Batch 1',
        ]);

        $students = User::factory()->student()->count(3)->create();

        foreach ($students as $index => $student) {
            $student->studentProfile()->create([
                'batch_id' => $batch->id,
                'id_passport' => 'ID'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
            ]);

            Enrollment::factory()->create([
                'user_id' => $student->id,
                'course_id' => $course->id,
                'status' => EnrollmentStatus::Active,
                'progress_percent' => 0,
            ]);
        }

        $outsider = User::factory()->student()->create();
        Enrollment::factory()->create([
            'user_id' => $outsider->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Active,
            'progress_percent' => 20,
        ]);

        $this->artisan('batches:mark-complete', [
            '--batch' => 1,
            '--course' => $course->slug,
        ])->assertSuccessful();

        foreach ($students as $student) {
            $enrollment = Enrollment::query()
                ->where('user_id', $student->id)
                ->where('course_id', $course->id)
                ->firstOrFail();

            $this->assertSame(100, $enrollment->progress_percent);
            $this->assertSame(EnrollmentStatus::Completed, $enrollment->status);
        }

        $outsiderEnrollment = Enrollment::query()
            ->where('user_id', $outsider->id)
            ->where('course_id', $course->id)
            ->firstOrFail();

        $this->assertSame(20, $outsiderEnrollment->progress_percent);
        $this->assertSame(EnrollmentStatus::Active, $outsiderEnrollment->status);
    }

    public function test_running_twice_does_not_change_already_complete_rows(): void
    {
        $course = Course::factory()->create();
        $batch = Batch::factory()->create(['course_id' => $course->id, 'number' => 1]);
        $student = User::factory()->student()->create();
        $student->studentProfile()->create(['batch_id' => $batch->id]);

        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Completed,
            'progress_percent' => 100,
        ]);

        $this->artisan('batches:mark-complete', ['--batch' => 1])
            ->expectsOutputToContain('Updated: 0')
            ->assertSuccessful();

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'progress_percent' => 100,
            'status' => EnrollmentStatus::Completed->value,
        ]);
    }
}
