<?php

namespace Database\Factories;

use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company().' Laboratory';

        return [
            'plan_id' => Plan::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'phone' => fake()->optional()->phoneNumber(),
            'address' => fake()->optional()->address(),
            'email' => fake()->optional()->safeEmail(),
            'timezone' => 'Asia/Kabul',
            'currency' => 'AFN',
            'status' => TenantStatus::Active,
            'settings' => [],
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TenantStatus::Suspended,
        ]);
    }

    /**
     * Indicate that the tenant is on the Solo plan, reusing it when it already exists (its slug is unique).
     */
    public function solo(): static
    {
        return $this->state(fn (array $attributes) => [
            'plan_id' => fn () => Plan::query()->where('slug', Plan::SOLO_SLUG)->value('id') ?? Plan::factory()->solo(),
        ]);
    }

    /**
     * Indicate a tenant whose plan allows the given role.
     */
    public function forRole(UserRole $role): static
    {
        if ($role === UserRole::Owner) {
            return $this->solo();
        }

        return $this->state(fn (array $attributes) => [
            'plan_id' => Plan::factory()->state([
                'max_users' => 4,
                'allowed_roles' => array_values(array_unique([
                    UserRole::Doctor->value,
                    $role->value,
                ])),
            ]),
        ]);
    }
}
