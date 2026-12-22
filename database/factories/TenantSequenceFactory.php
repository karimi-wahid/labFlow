<?php

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Models\TenantSequence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantSequence>
 */
class TenantSequenceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => DocumentType::Order,
            'next_number' => 1,
        ];
    }
}
