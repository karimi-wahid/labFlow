<?php

use App\Enums\UserRole;
use App\Exceptions\Domain\PlanRoleNotAllowedException;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PlanSeeder;

/**
 * @return array<string, array{0: string, 1: UserRole, 2: bool}>
 */
function planRoleAllowanceRows(): array
{
    $allowedByPlan = [
        'solo' => ['Owner'],
        'basic' => ['Doctor', 'LabTechnician'],
        'standard' => ['Doctor', 'Receptionist', 'LabTechnician'],
        'professional' => ['Doctor', 'Receptionist', 'LabTechnician', 'Manager'],
    ];

    $rows = [];

    foreach ($allowedByPlan as $slug => $allowed) {
        foreach (UserRole::cases() as $role) {
            $rows[$slug.' / '.$role->value] = [
                $slug,
                $role,
                in_array($role->value, $allowed, true),
            ];
        }
    }

    return $rows;
}

dataset('plan role allowances', planRoleAllowanceRows());

function entitlementPlan(string $slug): Plan
{
    (new PlanSeeder)->run();

    return Plan::query()->where('slug', $slug)->firstOrFail();
}

function entitlementTenant(string $slug): Tenant
{
    return Tenant::factory()->create([
        'plan_id' => entitlementPlan($slug)->id,
    ]);
}

function entitlementUser(Tenant $tenant, UserRole $role, bool $isActive = true): User
{
    return User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => $role,
        'is_active' => $isActive,
    ]);
}

test('each plan allows only its §3 roles', function (string $slug, UserRole $role, bool $allowed) {
    expect(entitlementPlan($slug)->allowsRole($role))->toBe($allowed);
})->with('plan role allowances');

test('tenant allowed roles come from its plan', function (string $slug, array $expected) {
    $tenant = entitlementTenant($slug);

    $expectedRoles = array_map(
        static fn (string $role): UserRole => UserRole::from($role),
        $expected,
    );

    expect($tenant->allowedRoles())->toBe($expectedRoles);
})->with([
    'solo' => ['solo', ['Owner']],
    'basic' => ['basic', ['Doctor', 'LabTechnician']],
    'standard' => ['standard', ['Doctor', 'Receptionist', 'LabTechnician']],
    'professional' => ['professional', ['Doctor', 'Receptionist', 'LabTechnician', 'Manager']],
]);

test('active users count excludes deactivated users and other tenants', function () {
    $tenant = entitlementTenant('professional');
    $otherTenant = entitlementTenant('professional');

    entitlementUser($tenant, UserRole::Doctor);
    entitlementUser($tenant, UserRole::Manager);
    entitlementUser($tenant, UserRole::Receptionist, isActive: false);
    entitlementUser($otherTenant, UserRole::Doctor);

    expect($tenant->activeUsersCount())->toBe(2)
        ->and($otherTenant->activeUsersCount())->toBe(1);
});

test('can add user respects each plan seat limit', function (string $slug, UserRole $role, int $seats) {
    $tenant = entitlementTenant($slug);

    for ($index = 1; $index < $seats; $index++) {
        entitlementUser($tenant, $role);
    }

    expect($tenant->activeUsersCount())->toBe($seats - 1)
        ->and($tenant->canAddUser())->toBeTrue();

    entitlementUser($tenant, $role);

    expect($tenant->activeUsersCount())->toBe($seats)
        ->and($tenant->canAddUser())->toBeFalse();
})->with([
    'basic' => ['basic', UserRole::Doctor, 2],
    'standard' => ['standard', UserRole::Doctor, 3],
    'professional' => ['professional', UserRole::Doctor, 4],
]);

test('solo tenants can never add users even without active users', function () {
    $tenant = entitlementTenant('solo');

    expect($tenant->activeUsersCount())->toBe(0)
        ->and($tenant->canAddUser())->toBeFalse();
});

test('deactivated users free up a seat', function () {
    $tenant = entitlementTenant('basic');
    $active = entitlementUser($tenant, UserRole::Doctor);
    entitlementUser($tenant, UserRole::LabTechnician, isActive: false);

    expect($tenant->activeUsersCount())->toBe(1)
        ->and($tenant->canAddUser())->toBeTrue();

    $active->is_active = false;
    $active->save();

    expect($tenant->activeUsersCount())->toBe(0)
        ->and($tenant->canAddUser())->toBeTrue();
});

test('a user cannot be saved with a role the tenant plan does not allow', function () {
    $tenant = entitlementTenant('basic');

    expect(fn () => entitlementUser($tenant, UserRole::Receptionist))
        ->toThrow(PlanRoleNotAllowedException::class, 'The [Receptionist] role is not allowed on this laboratory\'s plan.');

    expect(User::query()->where('tenant_id', $tenant->id)->count())->toBe(0);
});
