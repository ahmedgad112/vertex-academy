<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicGraduatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_graduates_index_lists_graduates_grouped_by_course(): void
    {
        $alpha = Course::factory()->create(['title' => 'Alpha Program']);
        $beta = Course::factory()->create(['title' => 'Beta Program']);

        $alice = User::factory()->student()->create(['name' => 'Alice Graduate']);
        StudentProfile::query()->create([
            'user_id' => $alice->id,
            'affiliation' => 'Demo Hospital',
        ]);
        Certificate::factory()->published()->create([
            'user_id' => $alice->id,
            'course_id' => $alpha->id,
        ]);

        $bob = User::factory()->student()->create(['name' => 'Bob Graduate']);
        StudentProfile::query()->create([
            'user_id' => $bob->id,
            'affiliation' => 'City Lab',
        ]);
        Certificate::factory()->published()->create([
            'user_id' => $bob->id,
            'course_id' => $beta->id,
        ]);

        $hidden = User::factory()->student()->create(['name' => 'Hidden Graduate']);
        Certificate::factory()->create([
            'user_id' => $hidden->id,
            'course_id' => $alpha->id,
            'published_at' => null,
        ]);

        $this->get(route('graduates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Graduates/Index')
                ->has('courseGroups', 2)
                ->where('courseGroups.0.course_title', 'Alpha Program')
                ->where('courseGroups.0.graduates.0.name', 'Alice Graduate')
                ->where('courseGroups.0.graduates.0.affiliation', 'Demo Hospital')
                ->where('courseGroups.1.course_title', 'Beta Program')
                ->where('courseGroups.1.graduates.0.name', 'Bob Graduate')
                ->missing('courseGroups.0.graduates.0.email')
                ->missing('courseGroups.0.graduates.1'));
    }

    public function test_public_and_admin_course_pages_do_not_include_graduates_sections(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create();
        $student = User::factory()->student()->create(['name' => 'Alice Graduate']);
        Certificate::factory()->published()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        $this->get(route('courses.show', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/CourseShow')
                ->missing('graduateGroups')
                ->missing('courseGroups'));

        $this->actingAs($admin)
            ->get(route('admin.courses.show', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Courses/Show')
                ->missing('graduateGroups')
                ->missing('courseGroups'));
    }

    public function test_graduate_profile_shows_courses_and_certificates_without_contact_details(): void
    {
        $course = Course::factory()->create(['title' => 'ISO 15189 Program']);
        $student = User::factory()->student()->create(['name' => 'Alice Graduate', 'email' => 'alice@example.com']);
        StudentProfile::query()->create([
            'user_id' => $student->id,
            'affiliation' => 'City Lab',
            'phone' => '01000000000',
        ]);
        $certificate = Certificate::factory()->published()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'issued_at' => '2026-01-15',
        ]);

        $token = $student->ensureCertificateToken();

        $this->get(route('graduates.show', $token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Graduates/Show')
                ->where('graduate.name', 'Alice Graduate')
                ->where('graduate.affiliation', 'City Lab')
                ->has('courses', 1)
                ->where('courses.0.title', 'ISO 15189 Program')
                ->has('certificates', 1)
                ->where('certificates.0.serial', $certificate->serial)
                ->where('certificates.0.published', true)
                ->where('viewerIsAdmin', false)
                ->where('canDownloadCertificates', false)
                ->missing('graduate.email')
                ->missing('graduate.phone'));
    }

    public function test_admin_can_see_unpublished_certificates_on_graduate_profile(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->create(['title' => 'ISO 15189 Program']);
        $student = User::factory()->student()->create(['name' => 'Alice Graduate']);
        StudentProfile::query()->create([
            'user_id' => $student->id,
            'affiliation' => 'City Lab',
        ]);
        $certificate = Certificate::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'published_at' => null,
        ]);

        $token = $student->ensureCertificateToken();

        $this->get(route('graduates.show', $token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Graduates/Show')
                ->has('certificates', 0));

        $this->actingAs($admin)
            ->get(route('graduates.show', $token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Graduates/Show')
                ->where('viewerIsAdmin', true)
                ->has('certificates', 1)
                ->where('certificates.0.serial', $certificate->serial)
                ->where('certificates.0.published', false));
    }

    public function test_certificate_qr_targets_the_graduate_profile(): void
    {
        $student = User::factory()->student()->create();
        $certificate = Certificate::factory()->published()->create(['user_id' => $student->id]);

        $this->assertSame(
            route('graduates.show', $student->fresh()->ensureCertificateToken()),
            $certificate->fresh()->load('user')->verificationUrl(),
        );
    }

    public function test_legacy_certificate_qr_route_redirects_to_graduate_profile(): void
    {
        $student = User::factory()->student()->create();
        Certificate::factory()->published()->create(['user_id' => $student->id]);
        $token = $student->ensureCertificateToken();

        $this->get(route('certificates.student', $token))
            ->assertRedirect(route('graduates.show', $token));
    }

    public function test_only_the_graduate_or_admin_can_see_certificate_download_actions(): void
    {
        $student = User::factory()->student()->create(['name' => 'Alice Graduate']);
        $other = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();
        StudentProfile::query()->create([
            'user_id' => $student->id,
            'affiliation' => 'City Lab',
        ]);
        Certificate::factory()->published()->create(['user_id' => $student->id]);
        $token = $student->ensureCertificateToken();

        $this->get(route('graduates.show', $token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canDownloadCertificates', false));

        $this->actingAs($other)
            ->get(route('graduates.show', $token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canDownloadCertificates', false));

        $this->actingAs($student)
            ->get(route('graduates.show', $token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canDownloadCertificates', true)
                ->has('certificates', 1));

        $this->actingAs($admin)
            ->get(route('graduates.show', $token))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canDownloadCertificates', true)
                ->where('viewerIsAdmin', true));
    }
}
