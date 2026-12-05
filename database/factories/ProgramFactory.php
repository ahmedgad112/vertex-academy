<?php

namespace Database\Factories;

use App\Enums\ProgramKind;
use App\Models\Program;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'kind' => ProgramKind::Training,
            'name_en' => fake()->unique()->words(4, true),
            'name_ar' => 'برنامج تجريبي',
            'sort_order' => 0,
            'is_published' => true,
        ];
    }

    public function ofKind(ProgramKind $kind): static
    {
        return $this->state(fn () => ['kind' => $kind]);
    }

    public function withoutSchool(): static
    {
        return $this->state(fn () => ['school_id' => null]);
    }

    public function unpublished(): static
    {
        return $this->state(fn () => ['is_published' => false]);
    }
}
