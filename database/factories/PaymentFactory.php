<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'amount_minor' => fake()->numberBetween(1, 10) * 1000,
            'method' => fake()->randomElement(PaymentMethod::cases()),
            'paid_at' => now()->toDateString(),
            'reference' => fake()->optional()->bothify('REF-####'),
            'note' => null,
            'received_by' => null,
        ];
    }
}
