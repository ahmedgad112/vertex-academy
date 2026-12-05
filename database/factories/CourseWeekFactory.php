<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseWeek;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseWeek>
 */
class CourseWeekFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'title' => 'Week '.fake()->numberBetween(1, 12).' - '.fake()->words(3, true),
            'position' => 1,
        ];
    }

    public function ownedBy(User $instructor): static
    {
        return $this->state(['instructor_id' => $instructor->id]);
    }
}
