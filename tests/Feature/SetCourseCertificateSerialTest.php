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

class SetCourseCertificateSerialTest extends TestCase
{
    use RefreshDatabase;

    private function enrolledStudent(Course $course, Batch $batch, string $name): User
    {
        $student = User::factory()->create(['name' => $name]);

        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => $batch->id]);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        return $student;
    }

    public function test_admin_can_set_a_manual_serial_on_an_existing_certificate(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);
        $student = $this->enrolledStudent($course, $batch, 'Alice Example');

        $certificate = Certificate::factory()->create([
            'user_id' => $student->id,
            'batch_id' => $batch->id,
            'course_id' => $course->id,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.courses.certificates.serial', $course), [
                'user_id' => $student->id,
                'serial' => 'CUSTOM-100',
            ])
            ->assertRedirect(route('admin.courses.show', $course))
            ->assertSessionHas('success');

        $this->assertSame('CUSTOM-100', $certificate->fresh()->serial);
        $this->assertSame(1, Certificate::query()->count());
    }

    public function test_admin_can_create_a_certificate_by_saving_a_manual_serial(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);
        $student = $this->enrolledStudent($course, $batch, 'Alice Example');

        $this->actingAs($admin)
            ->patch(route('admin.courses.certificates.serial', $course), [
                'user_id' => $student->id,
                'serial' => 'MANUAL-42',
            ])
            ->assertRedirect(route('admin.courses.show', $course));

        $certificate = Certificate::query()->firstOrFail();

        $this->assertSame($student->id, $certificate->user_id);
        $this->assertSame($course->id, $certificate->course_id);
        $this->assertSame('MANUAL-42', $certificate->serial);
        $this->assertNull($certificate->published_at);
    }

    public function test_manual_serial_must_be_unique_across_certificates(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $otherCourse = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id, $otherCourse->id]);

        $alice = $this->enrolledStudent($course, $batch, 'Alice Example');
        $bob = $this->enrolledStudent($course, $batch, 'Bob Example');

        Certificate::factory()->create([
            'user_id' => $alice->id,
            'batch_id' => $batch->id,
            'course_id' => $otherCourse->id,
            'serial' => 'TAKEN-1',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.courses.certificates.serial', $course), [
                'user_id' => $bob->id,
                'serial' => 'TAKEN-1',
            ])
            ->assertSessionHasErrors('serial');

        $this->assertSame(1, Certificate::query()->count());
    }

    public function test_generate_one_keeps_an_existing_manual_serial(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);
        $student = $this->enrolledStudent($course, $batch, 'Alice Example');

        $this->actingAs($admin)->patch(route('admin.courses.certificates.serial', $course), [
            'user_id' => $student->id,
            'serial' => 'KEEP-ME',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.generate-one', $course), [
                'user_id' => $student->id,
            ])
            ->assertRedirect(route('admin.courses.show', $course));

        $this->assertSame(1, Certificate::query()->count());
        $this->assertSame('KEEP-ME', Certificate::query()->firstOrFail()->serial);
    }

    public function test_students_cannot_set_certificate_serials(): void
    {
        $student = User::factory()->student()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);
        $learner = $this->enrolledStudent($course, $batch, 'Alice Example');

        $this->actingAs($student)
            ->patch(route('admin.courses.certificates.serial', $course), [
                'user_id' => $learner->id,
                'serial' => 'NOPE-1',
            ])
            ->assertRedirect(route('student.dashboard'));

        $this->assertSame(0, Certificate::query()->count());
    }
}
