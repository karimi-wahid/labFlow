<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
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
            'status' => InvoiceStatus::Unpaid,
            'created_by' => null,
        ];
    }

    /**
     * Indicate that half of the invoice was paid, with a matching payment.
     */
    public function partial(): static
    {
        return $this->state(function (array $attributes): array {
            $paidMinor = intdiv($attributes['total_minor'], 2);

            return [
                'paid_minor' => $paidMinor,
                'balance_minor' => $attributes['total_minor'] - $paidMinor,
                'status' => InvoiceStatus::Partial,
            ];
        })->withMatchingPayment();
    }

    /**
     * Indicate that the invoice was paid in full, with a matching payment.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'paid_minor' => $attributes['total_minor'],
            'balance_minor' => 0,
            'status' => InvoiceStatus::Paid,
        ])->withMatchingPayment();
    }

    /**
     * Record one payment for the paid amount so payments and totals agree.
     */
    private function withMatchingPayment(): static
    {
        return $this->afterCreating(function (Invoice $invoice): void {
            Payment::factory()->for($invoice)->create([
                'amount_minor' => $invoice->paid_minor,
            ]);
        });
    }
}
