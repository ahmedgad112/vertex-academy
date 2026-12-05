<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InstructorUserSeeder extends Seeder
{
    public const EMAIL = 'instructor@vertexacademy.com';

    public const PASSWORD = 'instructor123';

    /**
     * Create the default instructor login for the academy portal.
     */
    public function run(): void
    {
        $role = Role::query()->where('key', UserRole::Instructor->value)->firstOrFail();

        $instructor = User::query()->updateOrCreate(
            ['email' => self::EMAIL],
            [
                'name' => 'Instructor',
                'password' => Hash::make(self::PASSWORD),
                'role' => $role->key,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $course = Course::query()
            ->where('slug', 'comprehensive-accreditation-program-iso-15189')
            ->orWhere('title', 'like', '%ISO 15189%')
            ->first();

        if ($course !== null && ! $course->isTaughtBy($instructor)) {
            $existing = $course->instructors()->pluck('users.id')->all();
            $course->assignInstructors(array_values(array_unique([...$existing, $instructor->id])));
        }

        $this->command?->info('Instructor ready: '.self::EMAIL.' / '.self::PASSWORD);
    }
}
