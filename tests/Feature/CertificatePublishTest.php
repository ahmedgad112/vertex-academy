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

class CertificatePublishTest extends TestCase
{
    use RefreshDatabase;

    private function studentInCourseBatch(Course $course, Batch $batch, string $name = 'Alice Example'): User
    {
        $student = User::factory()->student()->create(['name' => $name]);
        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => $batch->id]);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        return $student;
    }

    public function test_generated_certificates_are_unpublished_and_hidden_from_students(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);
        $student = $this->studentInCourseBatch($course, $batch);

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.generate', $course))
            ->assertRedirect(route('admin.courses.show', $course));

        $certificate = Certificate::query()->firstOrFail();
        $this->assertNull($certificate->published_at);

        $this->actingAs($student)
            ->get(route('student.courses.learn', $course))
            ->assertInertia(fn ($page) => $page->where('certificateUrl', null));

        $this->actingAs($student)
            ->get(route('student.courses.certificate', $course))
            ->assertNotFound();
    }

    public function test_admin_can_publish_selected_student_certificates(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);

        $alice = $this->studentInCourseBatch($course, $batch, 'Alice Example');
        $bob = $this->studentInCourseBatch($course, $batch, 'Bob Example');

        $this->actingAs($admin)->post(route('admin.courses.certificates.generate', $course));

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.publish', $course), [
                'user_ids' => [$alice->id],
            ])
            ->assertRedirect(route('admin.courses.show', $course));

        $this->assertNotNull(
            Certificate::query()->where('user_id', $alice->id)->value('published_at'),
        );
        $this->assertNull(
            Certificate::query()->where('user_id', $bob->id)->value('published_at'),
        );

        $this->actingAs($alice)
            ->get(route('student.courses.learn', $course))
            ->assertInertia(fn ($page) => $page->where(
                'certificateUrl',
                route('student.courses.certificate', $course),
            ));

        $this->actingAs($alice)
            ->get(route('student.courses.certificate', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Student/Certificate/Show')
                ->where('certificate.name', 'Alice Example'));

        $this->actingAs($alice)
            ->get(route('student.courses.certificate.pdf', $course))
            ->assertOk();

        $this->actingAs($bob)
            ->get(route('student.courses.certificate', $course))
            ->assertNotFound();
    }

    public function test_course_show_lists_all_certificates_including_published(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);
        $alice = $this->studentInCourseBatch($course, $batch, 'Alice Example');
        $bob = $this->studentInCourseBatch($course, $batch, 'Bob Example');

        $this->actingAs($admin)->post(route('admin.courses.certificates.generate', $course));
        $this->actingAs($admin)->post(route('admin.courses.certificates.publish', $course), [
            'user_ids' => [$alice->id],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.courses.show', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Courses/Show')
                ->has('courseCertificates', 2)
                ->where('courseCertificates.0.user_id', $alice->id)
                ->where('courseCertificates.0.published', true)
                ->where('courseCertificates.1.user_id', $bob->id)
                ->where('courseCertificates.1.published', false));
    }

    public function test_admin_can_unpublish_selected_student_certificates(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);
        $student = $this->studentInCourseBatch($course, $batch);

        $this->actingAs($admin)->post(route('admin.courses.certificates.generate', $course));
        $this->actingAs($admin)->post(route('admin.courses.certificates.publish', $course), [
            'user_ids' => [$student->id],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.unpublish', $course), [
                'user_ids' => [$student->id],
            ])
            ->assertRedirect(route('admin.courses.show', $course));

        $this->assertNull(
            Certificate::query()->where('user_id', $student->id)->value('published_at'),
        );

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        $this->actingAs($student)
            ->get(route('student.courses.certificate', $course))
            ->assertNotFound();
    }

    public function test_admin_can_publish_a_mixed_selection_of_published_and_unpublished_certificates(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);

        $alice = $this->studentInCourseBatch($course, $batch, 'Alice Example');
        $bob = $this->studentInCourseBatch($course, $batch, 'Bob Example');

        $this->actingAs($admin)->post(route('admin.courses.certificates.generate', $course));
        $this->actingAs($admin)->post(route('admin.courses.certificates.publish', $course), [
            'user_ids' => [$alice->id],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.publish', $course), [
                'user_ids' => [$alice->id, $bob->id],
            ])
            ->assertRedirect(route('admin.courses.show', $course))
            ->assertSessionHas('success');

        $this->assertNotNull(Certificate::query()->where('user_id', $alice->id)->value('published_at'));
        $this->assertNotNull(Certificate::query()->where('user_id', $bob->id)->value('published_at'));
    }
}
