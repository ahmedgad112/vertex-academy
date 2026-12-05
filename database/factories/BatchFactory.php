<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(2, 100000);

        return [
            'number' => $number,
            'name' => "Batch {$number}",
        ];
    }

    /**
     * Attach one or more courses after the batch is created.
     *
     * @param  Course|list<Course|int>|int|null  $courses
     */
    public function withCourses(Course|array|int|null $courses = null): static
    {
        return $this->afterCreating(function (Batch $batch) use ($courses): void {
            if ($courses === null) {
                $courses = Course::factory()->create();
            }

            $ids = collect(is_array($courses) ? $courses : [$courses])
                ->map(fn (Course|int $course) => $course instanceof Course ? $course->id : (int) $course)
                ->filter()
                ->unique()
                ->values()
                ->all();

            if ($ids !== []) {
                $batch->courses()->syncWithoutDetaching($ids);
            }
        });
    }
}
