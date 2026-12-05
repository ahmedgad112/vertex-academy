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

class AdminCourseCertificatesTest extends TestCase
{
    use RefreshDatabase;

    private function enrolledStudentInBatch(Course $course, Batch $batch, string $name): User
    {
        $student = User::factory()->create(['name' => $name]);

        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => $batch->id]);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        return $student;
    }

    public function test_course_page_lists_the_enrolled_students(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['title' => 'ISO 15189 Program']);
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->update(['course_id' => $course->id]);

        $this->enrolledStudentInBatch($course, $batch, 'Alice Example');
        $this->enrolledStudentInBatch($course, $batch, 'Bob Example');
        Enrollment::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.courses.show', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Courses/Show')
                ->where('course.title', 'ISO 15189 Program')
                ->has('students', 2)
                ->where('students.0.name', 'Alice Example')
                ->where('students.0.batch', 'Batch 1')
                ->has('batches', 1)
                ->where('can.generateCertificates', true));
    }

    public function test_generating_from_the_course_page_uses_the_course_batch(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->update(['course_id' => $course->id]);
        $otherBatch = Batch::createNext();

        $this->enrolledStudentInBatch($course, $batch, 'Alice Example');
        $this->enrolledStudentInBatch($course, $otherBatch, 'Carol Elsewhere');

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.generate', $course))
            ->assertRedirect(route('admin.courses.show', $course));

        $certificate = Certificate::query()->firstOrFail();

        $this->assertSame(1, Certificate::query()->count());
        $this->assertSame($batch->id, $certificate->batch_id);
        $this->assertSame($course->id, $certificate->course_id);
        $this->assertNull($certificate->published_at);
    }

    public function test_certificates_read_the_current_course_title_and_student_name(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['title' => 'Old Title']);
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->update(['course_id' => $course->id]);
        $student = $this->enrolledStudentInBatch($course, $batch, 'Alice Example');

        $this->actingAs($admin)->post(route('admin.courses.certificates.generate', $course));

        $course->update(['title' => 'New Title']);
        $student->update(['name' => 'Alice Renamed']);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page
                ->where('certificates.0.course', 'New Title')
                ->where('certificates.0.name', 'Alice Renamed'));
    }

    public function test_generating_without_a_batch_reports_an_error(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.generate', $course))
            ->assertSessionHasErrors('certificates');

        $this->assertSame(0, Certificate::query()->count());
    }
}
