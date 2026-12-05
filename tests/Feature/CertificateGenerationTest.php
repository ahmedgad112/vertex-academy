<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Certificate;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateGenerationTest extends TestCase
{
    use RefreshDatabase;

    private function studentInBatch(Batch $batch, string $name): User
    {
        $student = User::factory()->create(['name' => $name]);

        StudentProfile::query()->create(['user_id' => $student->id, 'batch_id' => $batch->id]);

        return $student;
    }

    public function test_admin_generates_one_certificate_per_student_of_the_batch(): void
    {
        $admin = User::factory()->admin()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $otherBatch = Batch::createNext();

        $this->studentInBatch($batch, 'Alice Example');
        $this->studentInBatch($batch, 'Bob Example');
        $this->studentInBatch($otherBatch, 'Carol Elsewhere');

        $this->actingAs($admin)
            ->post(route('admin.certificates.generate'), ['batch_id' => $batch->id])
            ->assertRedirect(route('admin.certificates.index', ['batch' => $batch->id]));

        $this->assertSame(2, Certificate::query()->where('batch_id', $batch->id)->count());
        $this->assertSame(0, Certificate::query()->where('batch_id', $otherBatch->id)->count());
    }

    public function test_certificates_page_only_exposes_the_name_and_serial(): void
    {
        $admin = User::factory()->admin()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $this->studentInBatch($batch, 'Alice Example');

        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id]);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['batch' => $batch->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Certificates/Index')
                ->has('certificates', 1, fn ($certificate) => $certificate
                    ->where('name', 'Alice Example')
                    ->where('serial', Certificate::serialFor(1))
                    ->etc()));
    }

    public function test_serial_numbers_are_unique_and_stable_when_generated_again(): void
    {
        $admin = User::factory()->admin()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $this->studentInBatch($batch, 'Alice Example');

        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id]);
        $firstSerial = Certificate::query()->firstOrFail()->serial;

        $this->studentInBatch($batch, 'Bob Example');
        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id]);

        $serials = Certificate::query()->orderBy('sequence')->pluck('serial');

        $this->assertCount(2, $serials);
        $this->assertSame($firstSerial, $serials->first());
        $this->assertCount(2, $serials->unique());
    }

    public function test_print_view_lists_the_batch_certificates(): void
    {
        $admin = User::factory()->admin()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();
        $this->studentInBatch($batch, 'Alice Example');
        $this->actingAs($admin)->post(route('admin.certificates.generate'), ['batch_id' => $batch->id]);

        $this->actingAs($admin)
            ->get(route('admin.certificates.print', ['batch' => $batch->id]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Certificates/Print')
                ->has('certificates', 1));
    }

    public function test_students_cannot_generate_certificates(): void
    {
        $student = User::factory()->student()->create();
        $batch = Batch::query()->where('number', 1)->firstOrFail();

        $this->actingAs($student)
            ->post(route('admin.certificates.generate'), ['batch_id' => $batch->id])
            ->assertRedirect(route('student.dashboard'));

        $this->assertSame(0, Certificate::query()->count());
    }
}
