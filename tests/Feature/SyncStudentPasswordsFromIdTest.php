<?php

namespace Tests\Feature;

use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SyncStudentPasswordsFromIdTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sets_student_passwords_to_their_national_id_only(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'keep-admin']);
        $instructor = User::factory()->instructor()->create(['password' => 'keep-instructor']);
        $student = User::factory()->student()->create(['password' => 'old-password']);
        StudentProfile::query()->create([
            'user_id' => $student->id,
            'id_passport' => '28501011234567',
        ]);
        $skipped = User::factory()->student()->create(['password' => 'keep-skipped']);
        StudentProfile::query()->create([
            'user_id' => $skipped->id,
            'id_passport' => null,
        ]);

        $this->artisan('students:sync-passwords-from-id')->assertSuccessful();

        $this->assertTrue(Hash::check('28501011234567', $student->fresh()->password));
        $this->assertTrue(Hash::check('keep-admin', $admin->fresh()->password));
        $this->assertTrue(Hash::check('keep-instructor', $instructor->fresh()->password));
        $this->assertTrue(Hash::check('keep-skipped', $skipped->fresh()->password));
    }
}
