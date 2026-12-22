<?php

namespace Database\Factories;

use App\Models\LabTestComponent;
use App\Models\ReferenceRange;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReferenceRange>
 */
class ReferenceRangeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lab_test_component_id' => LabTestComponent::factory(),
            'gender' => 'any',
            'age_min_months' => null,
            'age_max_months' => null,
            'low' => 1,
            'high' => 10,
            'critical_low' => null,
            'critical_high' => null,
            'text_range' => null,
        ];
    }
}
