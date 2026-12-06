<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    private string $csvPath;

    private string $credentialsPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->csvPath = tempnam(sys_get_temp_dir(), 'students');
        $this->credentialsPath = tempnam(sys_get_temp_dir(), 'credentials');

        file_put_contents($this->csvPath, implode("\n", [
            'name,email,id_passport,phone,country,affiliation',
            'Alice Example,Alice@Example.com,28501011234567,+201000000001,Egypt,Cairo Lab',
            'Bob Example,bob@example.com,,+201000000002,Egypt,',
        ]));
    }

    protected function tearDown(): void
    {
        @unlink($this->csvPath);
        @unlink($this->credentialsPath);

        parent::tearDown();
    }

    public function test_it_creates_student_accounts_in_the_batch_and_enrols_them(): void
    {
        $course = Course::factory()->create();

        $this->artisan('students:import', [
            'file' => $this->csvPath,
            '--batch' => 1,
            '--course' => $course->slug,
            '--credentials' => $this->credentialsPath,
        ])->assertSuccessful();

        $alice = User::query()->where('email', 'alice@example.com')->firstOrFail();
        $batch = Batch::query()->where('number', 1)->firstOrFail();

        $this->assertSame(UserRole::Learner, $alice->role);
        $this->assertNotNull($alice->email_verified_at);
        $this->assertSame($batch->id, $alice->studentProfile->batch_id);
        $this->assertSame('28501011234567', $alice->studentProfile->id_passport);
        $this->assertTrue($batch->fresh()->courses()->where('courses.id', $course->id)->exists());
        $this->assertSame(
            EnrollmentStatus::Active,
            $course->enrollments()->where('user_id', $alice->id)->firstOrFail()->status,
        );
        $this->assertSame(2, $course->enrollments()->count());
    }

    public function test_generated_passwords_let_the_students_sign_in(): void
    {
        $this->artisan('students:import', [
            'file' => $this->csvPath,
            '--credentials' => $this->credentialsPath,
        ])->assertSuccessful();

        $rows = array_map('str_getcsv', file($this->credentialsPath, FILE_IGNORE_NEW_LINES));
        $password = collect($rows)->first(fn (array $row) => str_contains($row[1], 'alice@'))[3];

        $this->post('/student/login', [
            'login' => '28501011234567',
            'password' => $password,
        ])->assertRedirect();

        $this->assertAuthenticated();
    }

    public function test_running_it_twice_does_not_duplicate_students(): void
    {
        $arguments = ['file' => $this->csvPath, '--credentials' => $this->credentialsPath];

        $this->artisan('students:import', $arguments)->assertSuccessful();
        $this->artisan('students:import', $arguments)->assertSuccessful();

        $this->assertSame(2, User::query()->where('role', UserRole::Learner)->count());
    }
}
