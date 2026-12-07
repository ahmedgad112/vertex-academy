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

class CertificateGraduatesVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function studentInCourseBatch(Course $course, Batch $batch, string $name): User
    {
        $student = User::factory()->student()->create(['name' => $name]);
        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => $batch->id]);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        return $student;
    }

    public function test_admin_can_hide_and_show_graduates_on_the_public_directory(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['title' => 'Visible Course']);
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);

        $alice = $this->studentInCourseBatch($course, $batch, 'Alice Graduate');
        $bob = $this->studentInCourseBatch($course, $batch, 'Bob Graduate');

        $this->actingAs($admin)->post(route('admin.courses.certificates.generate', $course));
        $this->actingAs($admin)->post(route('admin.courses.certificates.publish', $course), [
            'user_ids' => [$alice->id, $bob->id],
        ]);

        $this->get(route('graduates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Graduates/Index')
                ->has('courseGroups', 1)
                ->has('courseGroups.0.graduates', 2));

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.graduates', $course), [
                'user_ids' => [$bob->id],
                'show_on_graduates' => false,
            ])
            ->assertRedirect(route('admin.courses.show', $course));

        $this->assertFalse(
            (bool) Certificate::query()->where('user_id', $bob->id)->value('show_on_graduates'),
        );

        $this->get(route('graduates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('courseGroups', 1)
                ->has('courseGroups.0.graduates', 1)
                ->where('courseGroups.0.graduates.0.name', 'Alice Graduate'));

        $this->actingAs($admin)
            ->get(route('admin.courses.show', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Courses/Show')
                ->where('courseCertificates.0.show_on_graduates', true)
                ->where('courseCertificates.1.show_on_graduates', false));

        $this->actingAs($admin)
            ->post(route('admin.courses.certificates.graduates', $course), [
                'user_ids' => [$bob->id],
                'show_on_graduates' => true,
            ])
            ->assertRedirect(route('admin.courses.show', $course));

        $this->get(route('graduates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('courseGroups.0.graduates', 2));
    }

    public function test_graduate_profile_exposes_only_the_learner_name(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['title' => 'Visible Course']);
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $batch->courses()->sync([$course->id]);

        $alice = $this->studentInCourseBatch($course, $batch, 'Alice Graduate');

        $this->actingAs($admin)->post(route('admin.courses.certificates.generate', $course));
        $this->actingAs($admin)->post(route('admin.courses.certificates.publish', $course), [
            'user_ids' => [$alice->id],
        ]);

        auth()->logout();

        $this->get(route('graduates.show', $alice->fresh()->ensureCertificateToken()))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Graduates/Show')
                ->where('graduate.name', 'Alice Graduate')
                ->missing('courses')
                ->missing('certificates')
                ->missing('graduate.affiliation')
                ->missing('canDownloadCertificates'));
    }
}
