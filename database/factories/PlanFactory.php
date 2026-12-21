<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Plan '.fake()->unique()->numerify('####');

        return [
            'slug' => Str::slug($name),
            'name' => $name,
            'max_users' => fake()->numberBetween(1, 10),
            'allowed_roles' => ['Doctor'],
            'monthly_price_minor' => fake()->numberBetween(0, 500000),
            'features' => [],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * Indicate that the plan is the single-user Solo plan, the only one allowing the Owner role.
     */
    public function solo(): static
    {
        return $this->state(fn (array $attributes) => [
            'slug' => Plan::SOLO_SLUG,
            'name' => 'Solo',
            'max_users' => 1,
            'allowed_roles' => [UserRole::Owner->value],
        ]);
    }
}
