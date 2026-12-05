<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\User;
use Database\Seeders\InstructorUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InstructorAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_instructor_user_seeder_creates_login_ready_account(): void
    {
        $course = Course::factory()->create([
            'title' => 'Comprehensive Accreditation Program - ISO 15189',
            'slug' => 'comprehensive-accreditation-program-iso-15189',
        ]);

        $this->seed(InstructorUserSeeder::class);

        $instructor = User::query()->where('email', InstructorUserSeeder::EMAIL)->firstOrFail();

        $this->assertSame('Instructor', $instructor->name);
        $this->assertSame(UserRole::Instructor, $instructor->role);
        $this->assertTrue($instructor->is_active);
        $this->assertTrue(Hash::check(InstructorUserSeeder::PASSWORD, $instructor->password));
        $this->assertTrue($course->fresh()->isTaughtBy($instructor));

        $this->post(route('instructor.login'), [
            'login' => InstructorUserSeeder::EMAIL,
            'password' => InstructorUserSeeder::PASSWORD,
        ])->assertRedirect(route('instructor.dashboard', absolute: false));

        $this->assertAuthenticatedAs($instructor);

        $this->get(route('instructor.courses.index'))->assertOk();
        $this->get(route('instructor.attendance.index', $course))->assertOk();
    }
}
