<?php

namespace Database\Factories;

use App\Models\CertificateDesign;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CertificateDesign>
 */
class CertificateDesignFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'path' => CertificateDesign::DIRECTORY.'/'.Str::uuid().'.pdf',
            'original_name' => 'design.pdf',
            'size_bytes' => 150000,
            'uploaded_by' => null,
        ];
    }
}
