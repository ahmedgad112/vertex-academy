<?php

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'course_id' => Course::factory(),
            'status' => EnrollmentStatus::Active,
            'amount_paid_cents' => 0,
            'currency' => 'USD',
            'unlocked_at' => now(),
        ];
    }

    public function pendingPayment(): static
    {
        return $this->state(fn () => [
            'status' => EnrollmentStatus::PendingPayment,
            'amount_paid_cents' => 0,
            'payment_reference' => null,
            'paid_at' => null,
            'unlocked_at' => null,
        ]);
    }

    public function paid(int $amountCents = 9900): static
    {
        return $this->state(fn () => [
            'status' => EnrollmentStatus::Active,
            'amount_paid_cents' => $amountCents,
            'payment_reference' => 'PAY-'.fake()->unique()->numerify('######'),
            'paid_at' => now(),
            'unlocked_at' => now(),
        ]);
    }
}
