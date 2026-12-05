<?php

namespace Database\Factories;

use App\Enums\MaterialType;
use App\Models\Lecture;
use App\Models\LectureMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LectureMaterial>
 */
class LectureMaterialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lecture_id' => Lecture::factory(),
            'type' => MaterialType::Pdf,
            'title' => fake()->words(3, true),
            'path' => 'course-materials/test/'.fake()->uuid().'.pdf',
            'original_name' => 'slides.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'position' => 1,
        ];
    }

    public function video(): static
    {
        return $this->state(fn () => [
            'type' => MaterialType::Video,
            'path' => 'course-materials/test/'.fake()->uuid().'.mp4',
            'original_name' => 'lecture.mp4',
            'mime_type' => 'video/mp4',
        ]);
    }
}
