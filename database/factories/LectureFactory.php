<?php

namespace Database\Factories;

use App\Models\CourseWeek;
use App\Models\Lecture;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lecture>
 */
class LectureFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_week_id' => CourseWeek::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(10),
            'is_free_preview' => false,
            'position' => 1,
        ];
    }

    public function freePreview(): static
    {
        return $this->state(['is_free_preview' => true]);
    }
}
