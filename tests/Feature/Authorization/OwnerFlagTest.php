<?php

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Exceptions\Domain\PlanRoleNotAllowedException;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;

/**
 * @return array<int, string>
 */
function expectedOwnerFlagAdditions(): array
{
    return [
        'users.manage',
        'lab.settings.manage',
        'plan.view',
        'catalog.manage',
        'finance.view',
        'operations.view',
        'audit.view',
        'payments.record',
        'invoices.discount',
        'invoices.void',
    ];
}

/**
 * @return array<int, string>
 */
function clinicalPermissions(): array
{
    return [
        'patients.create',
        'patients.update',
        'orders.create',
        'orders.update',
        'orders.cancel',
        'samples.collect',
        'samples.receive',
        'samples.reject',
        'results.enter',
        'results.approve',
        'results.reject',
        'results.amend',
    ];
}

dataset('non solo roles', [
    'doctor' => [UserRole::Doctor],
    'receptionist' => [UserRole::Receptionist],
    'lab technician' => [UserRole::LabTechnician],
    'manager' => [UserRole::Manager],
]);

test('owner flag additions are exactly the administrative and billing oversight set', function () {
    $actual = array_map(
        static fn (Permission $permission): string => $permission->value,
        Permission::ownerFlagAdditions(),
    );
    $expected = expectedOwnerFlagAdditions();

    sort($actual);
    sort($expected);

    expect($actual)->toBe($expected);
});

test('owner flag additions never include clinical permissions', function () {
    $additions = array_map(
        static fn (Permission $permission): string => $permission->value,
        Permission::ownerFlagAdditions(),
    );

    expect(array_intersect($additions, clinicalPermissions()))->toBe([]);
});

test('owner flag adds exactly the oversight set on top of the role', function (UserRole $role) {
    $user = User::factory()->create([
        'role' => $role,
        'is_owner' => true,
    ]);

    $expected = array_values(array_unique([
        ...array_map(
            static fn (Permission $permission): string => $permission->value,
            $role->permissions(),
        ),
        ...expectedOwnerFlagAdditions(),
    ]));

    $actual = $user->permissionValues();

    sort($actual);
    sort($expected);

    expect($actual)->toBe($expected)
        ->and($user->isOwner())->toBeTrue();
})->with('non solo roles');

test('owner flag never grants clinical actions the role does not have', function (UserRole $role) {
    $user = User::factory()->create([
        'role' => $role,
        'is_owner' => true,
    ]);

    $baseline = array_map(
        static fn (Permission $permission): string => $permission->value,
        $role->permissions(),
    );

    foreach (clinicalPermissions() as $permission) {
        expect($user->hasPermission($permission))
            ->toBe(in_array($permission, $baseline, true));
    }
})->with('non solo roles');

test('the Owner role is valid only on the Solo plan', function () {
    $solo = Plan::factory()->create(['slug' => 'solo', 'allowed_roles' => ['Owner']]);
    $basic = Plan::factory()->create(['slug' => 'basic', 'allowed_roles' => ['Doctor', 'LabTechnician']]);
    $standard = Plan::factory()->create(['slug' => 'standard', 'allowed_roles' => ['Doctor', 'Receptionist', 'LabTechnician']]);
    $professional = Plan::factory()->create(['slug' => 'professional', 'allowed_roles' => ['Doctor', 'Receptionist', 'LabTechnician', 'Manager']]);

    expect($solo->allowsRole(UserRole::Owner))->toBeTrue()
        ->and($basic->allowsRole(UserRole::Owner))->toBeFalse()
        ->and($standard->allowsRole(UserRole::Owner))->toBeFalse()
        ->and($professional->allowsRole(UserRole::Owner))->toBeFalse();
});

test('the Owner role stays invalid on non-solo plans even if listed in allowed roles', function () {
    $basic = Plan::factory()->create([
        'slug' => 'basic',
        'allowed_roles' => ['Owner', 'Doctor'],
    ]);

    expect($basic->allowsRole(UserRole::Owner))->toBeFalse();
});

test('plan allowed roles control the remaining roles', function () {
    $basic = Plan::factory()->create([
        'slug' => 'basic',
        'allowed_roles' => ['Doctor', 'LabTechnician'],
    ]);

    expect($basic->allowsRole(UserRole::Doctor))->toBeTrue()
        ->and($basic->allowsRole(UserRole::LabTechnician))->toBeTrue()
        ->and($basic->allowsRole(UserRole::Receptionist))->toBeFalse()
        ->and($basic->allowsRole(UserRole::Manager))->toBeFalse()
        ->and($basic->allowsRole(UserRole::Owner))->toBeFalse();
});

test('an Owner can be saved in a Solo tenant', function () {
    $tenant = Tenant::factory()->solo()->create();

    $owner = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::Owner,
        'is_owner' => true,
    ]);

    $this->assertModelExists($owner);
    expect($owner->tenant->plan->slug)->toBe('solo');
});

test('an Owner cannot be saved outside a Solo tenant', function (?int $tenantId) {
    $email = 'owner@example.test';

    expect(fn () => User::factory()->create([
        'tenant_id' => $tenantId,
        'role' => UserRole::Owner,
        'email' => $email,
    ]))->toThrow(PlanRoleNotAllowedException::class, 'The [Owner] role is not allowed on this laboratory\'s plan.');

    $this->assertDatabaseMissing('users', ['email' => $email]);
})->with([
    'basic tenant' => [fn () => Tenant::factory()->create([
        'plan_id' => Plan::factory()->create(['slug' => 'basic', 'allowed_roles' => ['Doctor', 'LabTechnician']])->id,
    ])->id],
    'no tenant' => [null],
]);

test('an existing user cannot be changed to the Owner role outside a Solo tenant', function () {
    $doctor = User::factory()->role(UserRole::Doctor)->create();

    $doctor->role = UserRole::Owner;

    expect(fn () => $doctor->save())->toThrow(PlanRoleNotAllowedException::class);
    expect($doctor->fresh()->role)->toBe(UserRole::Doctor);
});

test('assignable roles follow the plan allowed roles', function () {
    $solo = Plan::factory()->create(['slug' => 'solo', 'allowed_roles' => ['Owner']]);
    $basic = Plan::factory()->create(['slug' => 'basic', 'allowed_roles' => ['Doctor', 'LabTechnician']]);
    $professional = Plan::factory()->create([
        'slug' => 'professional',
        'allowed_roles' => ['Doctor', 'Receptionist', 'LabTechnician', 'Manager'],
    ]);

    expect(UserRole::assignableForPlan($solo))->toBe([UserRole::Owner])
        ->and(UserRole::assignableForPlan($basic))->toBe([UserRole::Doctor, UserRole::LabTechnician])
        ->and(UserRole::assignableForPlan($professional))->toBe([
            UserRole::Doctor,
            UserRole::Receptionist,
            UserRole::LabTechnician,
            UserRole::Manager,
        ]);
});
