<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenerateCourseCertificateTest extends TestCase
{
    use RefreshDatabase;

    private function enrolledStudentInBatch(Course $course, Batch $batch, string $name): User
    {
        $student = User::factory()->create(['name' => $name]);

        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => $batch->id]);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        return $student;
    }

    public function test_admin_creates_a_certificate_for_one_enrolled_learner(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);

        $alice = $this->enrolledStudentInBatch($course, $batch, 'Alice Example');
        $bob = $this->enrolledStudentInBatch($course, $batch, 'Bob Example');

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.generate-one', $course), [
                'user_id' => $alice->id,
            ])
            ->assertRedirect(route('admin.courses.show', $course))
            ->assertSessionHas('success');

        $this->assertSame(1, Certificate::query()->count());

        $certificate = Certificate::query()->firstOrFail();

        $this->assertSame($alice->id, $certificate->user_id);
        $this->assertSame($course->id, $certificate->course_id);
        $this->assertSame($batch->id, $certificate->batch_id);
        $this->assertNull($certificate->published_at);
        $this->assertSame(0, Certificate::query()->where('user_id', $bob->id)->count());
    }

    public function test_creating_again_keeps_the_existing_serial(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);
        $alice = $this->enrolledStudentInBatch($course, $batch, 'Alice Example');

        $this->actingAs($admin)->post(route('admin.courses.certificates.generate-one', $course), [
            'user_id' => $alice->id,
        ]);

        $firstSerial = Certificate::query()->firstOrFail()->serial;

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.generate-one', $course), [
                'user_id' => $alice->id,
            ])
            ->assertRedirect(route('admin.courses.show', $course));

        $this->assertSame(1, Certificate::query()->count());
        $this->assertSame($firstSerial, Certificate::query()->firstOrFail()->serial);
    }

    public function test_rejects_learners_who_are_not_enrolled(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);

        $outsider = User::factory()->create();
        StudentProfile::query()->create(['user_id' => $outsider->id, 'batch_id' => $batch->id]);

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.generate-one', $course), [
                'user_id' => $outsider->id,
            ])
            ->assertSessionHasErrors('user_id');

        $this->assertSame(0, Certificate::query()->count());
    }

    public function test_rejects_enrolled_learners_without_a_batch(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $student = User::factory()->create(['name' => 'No Batch']);

        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => null]);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.generate-one', $course), [
                'user_id' => $student->id,
            ])
            ->assertSessionHasErrors('user_id');

        $this->assertSame(0, Certificate::query()->count());
    }

    public function test_students_cannot_create_individual_certificates(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);
        $learner = $this->enrolledStudentInBatch($course, $batch, 'Alice Example');

        $this->actingAs($student)
            ->post(route('admin.courses.certificates.generate-one', $course), [
                'user_id' => $learner->id,
            ])
            ->assertRedirect(route('student.dashboard'));

        $this->assertSame(0, Certificate::query()->count());
    }
}
