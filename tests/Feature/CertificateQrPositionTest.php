<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Certificate;
use App\Models\CertificateDesign;
use App\Models\Course;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateQrPositionTest extends TestCase
{
    use RefreshDatabase;

    private function studentInBatch(Batch $batch, string $name): User
    {
        $student = User::factory()->student()->create(['name' => $name]);

        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => $batch->id]);

        return $student;
    }

    public function test_the_editor_starts_from_the_default_position_when_none_is_saved(): void
    {
        $admin = User::factory()->admin()->create();
        $design = CertificateDesign::factory()->create(['name' => 'Gold border']);

        $this->actingAs($admin)
            ->get(route('admin.certificates.designs.edit', $design))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Certificates/DesignEditor')
                ->where('design.name', 'Gold border')
                ->where('design.url', route('certificate-designs.file', $design))
                ->where('design.is_custom', false)
                ->where('design.qr.x', 62)
                ->where('design.qr.y', 87.4)
                ->where('design.qr.size', 6.2)
                ->where('defaults.qr.x', 62)
                ->where('defaults.qr.y', 87.4)
                ->where('defaults.qr.size', 6.2)
                ->where('limits.qr.min', 3)
                ->where('limits.qr.max', 25));
    }

    public function test_admin_saves_a_custom_position_and_the_editor_loads_it_back(): void
    {
        $admin = User::factory()->admin()->create();
        $design = CertificateDesign::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.certificates.designs.layout.update', $design), ['qr_x' => 10.5, 'qr_y' => 20.25, 'qr_size' => 8])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $design->refresh();

        $this->assertTrue($design->hasCustomQrPosition());
        $this->assertSame(['x' => 10.5, 'y' => 20.25, 'size' => 8.0], $design->qrPosition());

        $this->actingAs($admin)
            ->get(route('admin.certificates.designs.edit', $design))
            ->assertInertia(fn ($page) => $page
                ->where('design.is_custom', true)
                ->where('design.qr.x', 10.5)
                ->where('design.qr.y', 20.25)
                ->where('design.qr.size', 8));
    }

    public function test_a_design_without_a_saved_position_falls_back_to_the_default(): void
    {
        $design = CertificateDesign::factory()->create();

        $this->assertFalse($design->hasCustomQrPosition());
        $this->assertSame(CertificateDesign::DEFAULT_QR, $design->qrPosition());
        $this->assertSame(['x' => 62.0, 'y' => 87.4, 'size' => 6.2], $design->qrPosition());
    }

    public function test_positions_outside_the_page_or_with_a_bad_size_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $design = CertificateDesign::factory()->create();
        $url = route('admin.certificates.designs.layout.update', $design);

        $this->actingAs($admin)->patch($url, [])->assertSessionHasErrors(['qr_x', 'qr_y', 'qr_size']);
        $this->actingAs($admin)->patch($url, ['qr_x' => 'left', 'qr_y' => 10, 'qr_size' => 6])->assertSessionHasErrors('qr_x');
        $this->actingAs($admin)->patch($url, ['qr_x' => -1, 'qr_y' => 10, 'qr_size' => 6])->assertSessionHasErrors('qr_x');
        $this->actingAs($admin)->patch($url, ['qr_x' => 10, 'qr_y' => 101, 'qr_size' => 6])->assertSessionHasErrors('qr_y');
        $this->actingAs($admin)->patch($url, ['qr_x' => 10, 'qr_y' => 10, 'qr_size' => 2])->assertSessionHasErrors('qr_size');
        $this->actingAs($admin)->patch($url, ['qr_x' => 10, 'qr_y' => 10, 'qr_size' => 26])->assertSessionHasErrors('qr_size');
        $this->actingAs($admin)->patch($url, ['qr_x' => 95, 'qr_y' => 10, 'qr_size' => 10])->assertSessionHasErrors('qr_x');
        $this->actingAs($admin)->patch($url, ['qr_x' => 10, 'qr_y' => 95, 'qr_size' => 10])->assertSessionHasErrors('qr_y');

        $this->assertFalse($design->fresh()->hasCustomQrPosition());

        $this->actingAs($admin)
            ->patch($url, ['qr_x' => 90, 'qr_y' => 100 - 10 * CertificateDesign::PAGE_ASPECT, 'qr_size' => 10])
            ->assertSessionHasNoErrors();

        $this->assertTrue($design->fresh()->hasCustomQrPosition());
    }

    public function test_students_cannot_open_the_editor_or_save_a_position(): void
    {
        $student = User::factory()->student()->create();
        $design = CertificateDesign::factory()->create();

        $this->actingAs($student)
            ->get(route('admin.certificates.designs.edit', $design))
            ->assertRedirect(route('student.dashboard'));

        $this->actingAs($student)
            ->patch(route('admin.certificates.designs.layout.update', $design), ['qr_x' => 10, 'qr_y' => 10, 'qr_size' => 6])
            ->assertRedirect(route('student.dashboard'));

        $this->assertFalse($design->fresh()->hasCustomQrPosition());
    }

    public function test_generation_uses_the_saved_position_of_the_design(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $design = CertificateDesign::factory()->create(['qr_x' => 12.5, 'qr_y' => 30, 'qr_size' => 9]);
        $this->studentInBatch($batch, 'Alice Example');
        $this->studentInBatch($batch, 'Bob Example');

        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id, 'design_id' => $design->id]);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page
                ->has('certificates', 2, fn ($certificate) => $certificate
                    ->where('qr.x', 12.5)
                    ->where('qr.y', 30)
                    ->where('qr.size', 9)
                    ->etc()));

        $this->actingAs($admin)
            ->get(route('admin.certificates.print', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page
                ->has('certificates', 2, fn ($certificate) => $certificate->where('qr.x', 12.5)->etc()));
    }

    public function test_moving_the_qr_code_moves_it_on_every_certificate_of_the_design(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $design = CertificateDesign::factory()->create();
        $this->studentInBatch($batch, 'Alice Example');

        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id, 'design_id' => $design->id]);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page->where('certificates.0.qr.x', 62)->where('certificates.0.qr.y', 87.4));

        $this->actingAs($admin)
            ->patch(route('admin.certificates.designs.layout.update', $design), ['qr_x' => 5, 'qr_y' => 6, 'qr_size' => 7]);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page
                ->where('certificates.0.qr.x', 5)
                ->where('certificates.0.qr.y', 6)
                ->where('certificates.0.qr.size', 7));
    }

    public function test_the_student_certificate_reads_the_position_of_its_design(): void
    {
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $design = CertificateDesign::factory()->create(['qr_x' => 20, 'qr_y' => 40, 'qr_size' => 10]);
        $student = $this->studentInBatch($batch, 'Alice Example');
        Certificate::factory()->create([
            'user_id' => $student->id,
            'batch_id' => $batch->id,
            'course_id' => $course->id,
            'certificate_design_id' => $design->id,
        ]);

        $this->actingAs($student)
            ->get(route('student.courses.certificate', $course))
            ->assertInertia(fn ($page) => $page
                ->where('certificate.qr.x', 20)
                ->where('certificate.qr.y', 40)
                ->where('certificate.qr.size', 10));

        $this->actingAs($student)
            ->get(route('student.courses.certificate.pdf', $course))
            ->assertInertia(fn ($page) => $page->where('certificates.0.qr.x', 20));
    }

    public function test_certificates_on_the_default_template_carry_no_custom_position(): void
    {
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $student = $this->studentInBatch($batch, 'Alice Example');
        Certificate::factory()->create(['user_id' => $student->id, 'batch_id' => $batch->id, 'course_id' => $course->id]);

        $this->actingAs($student)
            ->get(route('student.courses.certificate', $course))
            ->assertInertia(fn ($page) => $page->where('certificate.design_url', null)->where('certificate.qr', null));
    }
}
