<?php

namespace Database\Factories;

use App\Enums\SiteSection;
use App\Models\SiteItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteItem>
 */
class SiteItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'section' => SiteSection::News,
            'title_en' => fake()->sentence(4),
            'title_ar' => 'عنوان تجريبي',
            'sort_order' => 0,
            'is_published' => true,
        ];
    }

    public function inSection(SiteSection $section): static
    {
        return $this->state(fn () => ['section' => $section]);
    }

    public function unpublished(): static
    {
        return $this->state(fn () => ['is_published' => false]);
    }
}
