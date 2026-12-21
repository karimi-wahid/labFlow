<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes) => ($attributes['role'] ?? null) instanceof UserRole
                ? Tenant::factory()->forRole($attributes['role'])
                : Tenant::factory(),
            'is_platform_admin' => false,
            'role' => UserRole::Doctor,
            'is_owner' => false,
            'is_active' => true,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate the user's role.
     */
    public function role(UserRole $role): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => $role,
        ]);
    }

    /**
     * Indicate that the user is a Solo owner.
     */
    public function owner(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Owner,
            'is_owner' => true,
        ]);
    }

    /**
     * Indicate that the user is a platform administrator with no tenant.
     */
    public function platformAdmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'tenant_id' => null,
            'is_platform_admin' => true,
            'role' => null,
            'is_owner' => false,
        ]);
    }

    /**
     * Indicate that the user is a non-admin without a tenant.
     */
    public function withoutTenant(): static
    {
        return $this->state(fn (array $attributes) => [
            'tenant_id' => null,
            'is_platform_admin' => false,
            'role' => null,
            'is_owner' => false,
        ]);
    }
}
