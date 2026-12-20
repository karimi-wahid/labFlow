<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(1, 10) * 1000;

        return [
            'order_id' => Order::factory(),
            'invoice_number' => 'INV-'.fake()->unique()->numerify('######'),
            'subtotal_minor' => $subtotal,
            'discount_type' => null,
            'discount_value' => null,
            'discount_minor' => 0,
            'total_minor' => $subtotal,
            'paid_minor' => 0,
            'balance_minor' => $subtotal,
            'status' => 'unpaid',
            'created_by' => null,
        ];
    }
}
