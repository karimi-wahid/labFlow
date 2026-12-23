<?php

namespace Database\Factories;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'event' => 'record.updated',
            'subject_type' => null,
            'subject_id' => null,
            'description' => fake()->sentence(),
            'properties' => [],
            'ip' => fake()->ipv4(),
        ];
    }
}
