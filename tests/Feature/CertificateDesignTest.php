<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Certificate;
use App\Models\CertificateDesign;
use App\Models\Course;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificateDesignTest extends TestCase
{
    use RefreshDatabase;

    private function pdf(string $name = 'design.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< >>\nendobj\ntrailer\n<< >>\n%%EOF");
    }

    private function studentInBatch(Batch $batch, string $name): User
    {
        $student = User::factory()->student()->create(['name' => $name]);

        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => $batch->id]);

        return $student;
    }

    public function test_admin_uploads_a_pdf_design_to_the_private_disk(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.certificates.designs.store'), ['file' => $this->pdf('gold-border.pdf'), 'name' => 'Gold border'])
            ->assertRedirect();

        $design = CertificateDesign::query()->firstOrFail();

        $this->assertSame('Gold border', $design->name);
        $this->assertSame('gold-border.pdf', $design->original_name);
        $this->assertSame($admin->id, $design->uploaded_by);
        $this->assertStringStartsWith('certificate-designs/', $design->path);
        $this->assertStringEndsWith('.pdf', $design->path);
        Storage::disk('local')->assertExists($design->path);
    }

    public function test_the_design_name_defaults_to_the_file_name(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.certificates.designs.store'), ['file' => $this->pdf('Spring 2026.pdf')]);

        $this->assertSame('Spring 2026', CertificateDesign::query()->firstOrFail()->name);
    }

    public function test_only_pdf_files_within_the_size_limit_are_accepted(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.certificates.designs.store'), ['file' => UploadedFile::fake()->create('design.png', 100, 'image/png')])
            ->assertSessionHasErrors('file');

        $this->actingAs($admin)
            ->post(route('admin.certificates.designs.store'), ['file' => UploadedFile::fake()->create('script.exe', 100, 'application/octet-stream')])
            ->assertSessionHasErrors('file');

        $this->actingAs($admin)
            ->post(route('admin.certificates.designs.store'), ['file' => UploadedFile::fake()->create('huge.pdf', 10241, 'application/pdf')])
            ->assertSessionHasErrors('file');

        $this->actingAs($admin)
            ->post(route('admin.certificates.designs.store'), [])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, CertificateDesign::query()->count());

        $this->actingAs($admin)
            ->post(route('admin.certificates.designs.store'), ['file' => UploadedFile::fake()->create('max.pdf', 10240, 'application/pdf')])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, CertificateDesign::query()->count());
    }

    public function test_students_cannot_upload_or_delete_designs(): void
    {
        Storage::fake('local');
        $student = User::factory()->student()->create();
        $design = CertificateDesign::factory()->create();

        $this->actingAs($student)
            ->post(route('admin.certificates.designs.store'), ['file' => $this->pdf()])
            ->assertRedirect(route('student.dashboard'));

        $this->actingAs($student)
            ->delete(route('admin.certificates.designs.destroy', $design))
            ->assertRedirect(route('student.dashboard'));

        $this->assertSame(1, CertificateDesign::query()->count());
    }

    public function test_the_certificates_page_lists_designs_courses_and_batches(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create(['title' => 'ISO 15189 Program']);
        $batch = Batch::createNext($course->id);
        CertificateDesign::factory()->create(['name' => 'Gold border']);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Certificates/Index')
                ->has('designs', 1, fn ($design) => $design->where('name', 'Gold border')->etc())
                ->where('maxDesignSize', '10 MB')
                ->has('courses', 1, fn ($item) => $item->where('title', 'ISO 15189 Program')->etc())
                ->where('batches', fn ($batches) => $batches->contains(fn ($item) => $item['id'] === $batch->id && in_array($course->id, $item['course_ids'] ?? [], true))));
    }

    public function test_generating_with_a_design_prints_every_certificate_of_the_batch_on_it(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $otherBatch = Batch::createNext($course->id);
        $design = CertificateDesign::factory()->create();

        $this->studentInBatch($batch, 'Alice Example');
        $this->studentInBatch($batch, 'Bob Example');
        $this->studentInBatch($otherBatch, 'Carol Elsewhere');

        $this->actingAs($admin)
            ->post(route('admin.certificates.generate'), ['batch_id' => $batch->id, 'design_id' => $design->id])
            ->assertRedirect(route('admin.certificates.index', ['batch' => $batch->id]));

        $this->assertSame(2, Certificate::query()->where('batch_id', $batch->id)->where('certificate_design_id', $design->id)->count());
        $this->assertSame(0, Certificate::query()->where('batch_id', $otherBatch->id)->count());

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertInertia(fn ($page) => $page
                ->where('selectedDesignId', $design->id)
                ->has('certificates', 2, fn ($certificate) => $certificate
                    ->where('design_url', route('certificate-designs.file', $design))
                    ->etc()));
    }

    public function test_choosing_a_design_later_keeps_serial_numbers_and_switches_existing_certificates(): void
    {
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $design = CertificateDesign::factory()->create();
        $this->studentInBatch($batch, 'Alice Example');

        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id]);

        $certificate = Certificate::query()->firstOrFail();
        $this->assertNull($certificate->certificate_design_id);
        $serial = $certificate->serial;

        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id, 'design_id' => $design->id]);

        $this->assertSame(1, Certificate::query()->count());
        $this->assertSame($serial, $certificate->fresh()->serial);
        $this->assertSame($design->id, $certificate->fresh()->certificate_design_id);

        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id]);

        $this->assertSame($design->id, $certificate->fresh()->certificate_design_id);
    }

    public function test_an_unknown_design_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $batch = Batch::createNext();

        $this->actingAs($admin)
            ->post(route('admin.certificates.generate'), ['batch_id' => $batch->id, 'design_id' => 999])
            ->assertSessionHasErrors('design_id');
    }

    public function test_admins_and_the_owning_student_can_open_the_design_file_but_nobody_else(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $design = CertificateDesign::factory()->create();
        Storage::disk('local')->put($design->path, '%PDF-1.4 test');

        $owner = $this->studentInBatch($batch, 'Alice Example');
        $stranger = User::factory()->student()->create();
        Certificate::factory()->create([
            'user_id' => $owner->id,
            'batch_id' => $batch->id,
            'course_id' => $course->id,
            'certificate_design_id' => $design->id,
        ]);

        $this->actingAs($admin)
            ->get(route('certificate-designs.file', $design))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($owner)->get(route('certificate-designs.file', $design))->assertOk();
        $this->actingAs($stranger)->get(route('certificate-designs.file', $design))->assertForbidden();

        auth()->logout();
        $this->get(route('certificate-designs.file', $design))->assertRedirect(route('login'));
    }

    public function test_the_student_certificate_page_carries_the_design_url(): void
    {
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $design = CertificateDesign::factory()->create();
        $student = $this->studentInBatch($batch, 'Alice Example');
        Certificate::factory()->create([
            'user_id' => $student->id,
            'batch_id' => $batch->id,
            'course_id' => $course->id,
            'certificate_design_id' => $design->id,
        ]);

        $this->actingAs($student)
            ->get(route('student.courses.certificate', $course))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('certificate.design_url', route('certificate-designs.file', $design)));
    }

    public function test_certificates_without_a_design_use_the_default_template(): void
    {
        $course = Course::factory()->free()->create();
        $batch = Batch::createNext($course->id);
        $student = $this->studentInBatch($batch, 'Alice Example');
        Certificate::factory()->create(['user_id' => $student->id, 'batch_id' => $batch->id, 'course_id' => $course->id]);

        $this->actingAs($student)
            ->get(route('student.courses.certificate', $course))
            ->assertInertia(fn ($page) => $page->where('certificate.design_url', null));
    }

    public function test_deleting_a_design_removes_its_file_and_certificates_fall_back_to_the_default(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $batch = Batch::createNext();
        $design = CertificateDesign::factory()->create();
        Storage::disk('local')->put($design->path, '%PDF-1.4 test');
        $certificate = Certificate::factory()->create(['batch_id' => $batch->id, 'certificate_design_id' => $design->id]);

        $this->actingAs($admin)
            ->delete(route('admin.certificates.designs.destroy', $design))
            ->assertRedirect();

        $this->assertModelMissing($design);
        Storage::disk('local')->assertMissing($design->path);
        $this->assertNull($certificate->fresh()->certificate_design_id);
    }
}
