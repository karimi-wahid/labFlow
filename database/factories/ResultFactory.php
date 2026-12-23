<?php

namespace Database\Factories;

use App\Enums\AbnormalFlag;
use App\Models\LabTestComponent;
use App\Models\OrderItem;
use App\Models\Result;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Result>
 */
class ResultFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $numericValue = fake()->randomFloat(4, 0, 100);

        return [
            'order_item_id' => OrderItem::factory(),
            'lab_test_component_id' => LabTestComponent::factory(),
            'value' => (string) $numericValue,
            'numeric_value' => $numericValue,
            'abnormal_flag' => AbnormalFlag::Normal,
            'notes' => null,
        ];
    }
}
