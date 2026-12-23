<?php

namespace Database\Factories;

use App\Enums\OrderItemStatus;
use App\Models\LabTest;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'lab_test_id' => LabTest::factory(),
            'test_code' => 'TEST'.fake()->unique()->numerify('####'),
            'test_name' => fake()->words(2, true),
            'price_minor' => fake()->numberBetween(0, 100_000),
            'status' => OrderItemStatus::Pending,
            'sample_id' => null,
            'result_entered_by' => null,
            'result_entered_at' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'rejection_reason' => null,
            'amended_by' => null,
            'amended_at' => null,
            'amendment_reason' => null,
        ];
    }

    /**
     * Indicate that results were entered and are waiting for review.
     */
    public function resultEntered(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderItemStatus::ResultEntered,
            'result_entered_at' => now()->subHour(),
        ]);
    }

    /**
     * Indicate that the results were reviewed and approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderItemStatus::Approved,
            'result_entered_at' => now()->subHour(),
            'reviewed_at' => now(),
        ]);
    }
}
