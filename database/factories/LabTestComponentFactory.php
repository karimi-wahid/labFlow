<?php

namespace Database\Factories;

use App\Enums\InputType;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LabTestComponent>
 */
class LabTestComponentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lab_test_id' => LabTest::factory(),
            'name' => 'Component '.fake()->unique()->numerify('####'),
            'unit' => null,
            'input_type' => InputType::Numeric,
            'options' => null,
            'normal_value' => null,
            'is_required' => true,
            'sort_order' => 0,
        ];
    }
}
