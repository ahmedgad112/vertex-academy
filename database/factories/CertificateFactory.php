<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Certificate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Certificate>
 */
class CertificateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sequence = fake()->unique()->numberBetween(1, 1000000);

        return [
            'user_id' => User::factory(),
            'batch_id' => Batch::factory(),
            'course_id' => null,
            'sequence' => $sequence,
            'serial' => Certificate::serialFor($sequence),
            'issued_at' => now(),
            'published_at' => null,
            'show_on_graduates' => true,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'published_at' => now(),
            'show_on_graduates' => true,
        ]);
    }

    public function hiddenFromGraduates(): static
    {
        return $this->state(fn () => [
            'show_on_graduates' => false,
        ]);
    }
}
