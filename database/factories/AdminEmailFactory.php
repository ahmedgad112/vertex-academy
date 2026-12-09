<?php

namespace Database\Factories;

use App\Models\AdminEmail;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdminEmail>
 */
class AdminEmailFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sender_id' => User::factory()->admin(),
            'subject' => fake()->sentence(4),
            'body' => fake()->paragraphs(2, true),
            'audience' => 'learners',
            'recipient_count' => 3,
            'sent_count' => 3,
            'failed_count' => 0,
            'finished_at' => now(),
        ];
    }
}
