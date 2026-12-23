<?php

namespace Database\Factories;

use App\Enums\SampleStatus;
use App\Enums\SampleType;
use App\Models\Order;
use App\Models\Sample;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sample>
 */
class SampleFactory extends Factory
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
            'sample_code' => 'SMP-'.fake()->unique()->numerify('######'),
            'sample_type' => fake()->randomElement(SampleType::cases()),
            'status' => SampleStatus::Pending,
            'collected_by' => null,
            'collected_at' => null,
            'received_by' => null,
            'received_at' => null,
            'rejected_by' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
        ];
    }

    /**
     * Indicate that the sample was collected from the patient.
     */
    public function collected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SampleStatus::Collected,
            'collected_at' => now()->subMinutes(30),
        ]);
    }

    /**
     * Indicate that the laboratory received the collected sample.
     */
    public function received(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => SampleStatus::Received,
            'collected_at' => now()->subMinutes(30),
            'received_at' => now(),
        ]);
    }
}
