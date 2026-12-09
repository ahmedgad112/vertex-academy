<?php

namespace Database\Factories;

use App\Enums\InstructorRequestStatus;
use App\Models\InstructorProfile;
use App\Models\JobTitle;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InstructorProfile>
 */
class InstructorProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->instructor()->state(['is_active' => false]),
            'id_passport' => strtoupper(fake()->unique()->bothify('P#######')),
            'phone' => '+201'.fake()->numerify('#########'),
            'country' => 'Egypt',
            'nationality' => 'Egypt',
            'job_title_id' => JobTitle::factory(),
            'workplace' => fake()->company(),
            'id_document_path' => 'enrolment/ids/sample.pdf',
            'certificate_path' => 'enrolment/certificates/sample.pdf',
            'status' => InstructorRequestStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => InstructorRequestStatus::Approved, 'reviewed_at' => now()]);
    }
}
