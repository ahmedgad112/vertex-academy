<?php

namespace Tests\Feature;

use App\Actions\Certificates\GenerateBatchCertificates;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicStudentCertificatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_public_certificate_route_redirects_to_graduate_profile(): void
    {
        $student = User::factory()->student()->create(['name' => 'Alice Example']);
        Certificate::factory()->published()->create(['user_id' => $student->id]);
        $token = $student->ensureCertificateToken();

        $this->get(route('certificates.student', $token))
            ->assertRedirect(route('graduates.show', $token));
    }

    public function test_unknown_tokens_are_not_found(): void
    {
        $this->get(route('graduates.show', str_repeat('a', 32)))->assertNotFound();
    }

    public function test_the_token_is_random_stable_and_not_the_user_id(): void
    {
        $student = User::factory()->student()->create();
        $other = User::factory()->student()->create();

        $token = $student->ensureCertificateToken();

        $this->assertSame(32, strlen($token));
        $this->assertNotSame((string) $student->id, $token);
        $this->assertNotSame($token, $other->ensureCertificateToken());
        $this->assertSame($token, $student->fresh()->ensureCertificateToken());
    }

    public function test_the_token_never_leaks_through_user_serialization(): void
    {
        $student = User::factory()->student()->create();
        $student->ensureCertificateToken();

        $this->assertArrayNotHasKey('certificate_token', $student->fresh()->toArray());
    }

    public function test_certificate_payload_carries_the_qr_target_for_the_student(): void
    {
        $course = Course::factory()->create();
        $student = User::factory()->student()->create();
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
        Certificate::factory()->published()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        $expected = route('graduates.show', $student->fresh()->ensureCertificateToken());

        $this->actingAs($student)
            ->get(route('student.courses.certificate', $course))
            ->assertInertia(fn ($page) => $page->where('certificate.verify_url', $expected));
    }

    public function test_admin_certificate_views_carry_the_qr_target_of_each_student(): void
    {
        $admin = User::factory()->admin()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $student = User::factory()->student()->create();
        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => $batch->id]);

        app(GenerateBatchCertificates::class)->handle($batch);

        $expected = route('graduates.show', $student->fresh()->certificate_token);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page->where('certificates.0.verify_url', $expected));
    }

    public function test_generating_certificates_gives_every_student_a_token(): void
    {
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $student = User::factory()->student()->create();
        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => $batch->id]);

        app(GenerateBatchCertificates::class)->handle($batch);

        $this->assertNotNull($student->fresh()->certificate_token);
    }

    public function test_a_student_with_several_certificates_keeps_a_single_token(): void
    {
        $student = User::factory()->student()->create();
        Certificate::factory()->published()->count(2)->create(['user_id' => $student->id]);

        $urls = Certificate::query()->with('user')->where('user_id', $student->id)->get()
            ->map(fn (Certificate $certificate) => $certificate->verificationUrl());

        $this->assertCount(1, $urls->unique());
    }
}
