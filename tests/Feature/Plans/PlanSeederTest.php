<?php

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PlanSeeder;

dataset('seeded plans', [
    'solo' => [
        'solo',
        'Solo',
        1,
        [UserRole::Owner->value],
        1,
    ],
    'basic' => [
        'basic',
        'Basic',
        2,
        [UserRole::Doctor->value, UserRole::LabTechnician->value],
        2,
    ],
    'standard' => [
        'standard',
        'Standard',
        3,
        [UserRole::Doctor->value, UserRole::Receptionist->value, UserRole::LabTechnician->value],
        3,
    ],
    'professional' => [
        'professional',
        'Professional',
        4,
        [UserRole::Doctor->value, UserRole::Receptionist->value, UserRole::LabTechnician->value, UserRole::Manager->value],
        4,
    ],
]);

test('plan seeder seeds each subscription plan with seats, roles, price and features', function (
    string $slug,
    string $name,
    int $maxUsers,
    array $allowedRoles,
    int $sortOrder,
) {
    $this->seed(PlanSeeder::class);

    $plan = Plan::query()->where('slug', $slug)->first();

    expect($plan)->not->toBeNull()
        ->and($plan->name)->toBe($name)
        ->and($plan->max_users)->toBe($maxUsers)
        ->and($plan->allowed_roles)->toBe($allowedRoles)
        ->and($plan->sort_order)->toBe($sortOrder)
        ->and($plan->is_active)->toBeTrue()
        ->and($plan->monthly_price_minor)->toBe(0)
        ->and($plan->features)->toBeArray()
        ->and($plan->features)->toHaveKeys(['sms_alerts', 'multi_branch', 'api_access']);
})->with('seeded plans');

test('plan seeder seeds only the four subscription plans', function () {
    $this->seed(PlanSeeder::class);

    expect(Plan::query()->count())->toBe(4)
        ->and(Plan::query()->orderBy('sort_order')->pluck('slug')->all())
        ->toBe(['solo', 'basic', 'standard', 'professional']);
});

test('plan seeder can run twice without duplicating plans', function () {
    $this->seed(PlanSeeder::class);

    $this->seed(PlanSeeder::class);

    expect(Plan::query()->count())->toBe(4);
});

test('plan seeder keeps changes made to existing plans', function () {
    $this->seed(PlanSeeder::class);
    Plan::query()->where('slug', 'basic')->update([
        'name' => 'Basic Plus',
        'max_users' => 3,
        'monthly_price_minor' => 1_200_000,
        'is_active' => false,
    ]);

    $this->seed(PlanSeeder::class);

    $basic = Plan::query()->where('slug', 'basic')->firstOrFail();
    expect($basic->name)->toBe('Basic Plus')
        ->and($basic->max_users)->toBe(3)
        ->and($basic->monthly_price_minor)->toBe(1_200_000)
        ->and($basic->is_active)->toBeFalse();
});

test('plan seeder recreates a missing plan', function () {
    $this->seed(PlanSeeder::class);
    Plan::query()->where('slug', 'standard')->delete();

    $this->seed(PlanSeeder::class);

    expect(Plan::query()->where('slug', 'standard')->value('max_users'))->toBe(3);
});

test('database seeder can run twice and puts the test user on the seeded Solo plan', function () {
    $this->seed(DatabaseSeeder::class);

    $this->seed(DatabaseSeeder::class);

    $testUser = User::query()->where('email', 'test@example.com')->sole();
    expect(Plan::query()->pluck('slug')->sort()->values()->all())->toBe(['basic', 'professional', 'solo', 'standard']);
    expect($testUser->role)->toBe(UserRole::Owner)
        ->and($testUser->is_owner)->toBeTrue()
        ->and($testUser->tenant->plan->slug)->toBe('solo');
});
