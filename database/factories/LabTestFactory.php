<?php

namespace Database\Factories;

use App\Enums\SampleType;
use App\Models\LabTest;
use App\Models\TestCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LabTest>
 */
class LabTestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'test_category_id' => TestCategory::factory(),
            'code' => 'TEST'.fake()->unique()->numerify('####'),
            'name' => fake()->words(2, true),
            'sample_type' => SampleType::Serum,
            'method' => null,
            'price_minor' => fake()->numberBetween(0, 100_000),
            'turnaround_hours' => null,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
