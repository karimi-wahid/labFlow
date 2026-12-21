<?php

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * The §4 permission matrix, written out independently of the implementation.
 *
 * @return array<string, array{0: UserRole, 1: array<int, string>}>
 */
function expectedRolePermissions(): array
{
    return [
        'Owner (Solo)' => [UserRole::Owner, [
            'patients.view',
            'patients.create',
            'patients.update',
            'orders.view',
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
            'reports.view',
            'reports.print',
            'invoices.view',
            'invoices.discount',
            'invoices.void',
            'payments.record',
            'finance.view',
            'operations.view',
            'catalog.manage',
            'users.manage',
            'lab.settings.manage',
            'plan.view',
            'audit.view',
        ]],
        'Doctor' => [UserRole::Doctor, [
            'patients.view',
            'patients.create',
            'patients.update',
            'orders.view',
            'orders.create',
            'orders.update',
            'orders.cancel',
            'samples.collect',
            'results.approve',
            'results.reject',
            'results.amend',
            'reports.view',
            'reports.print',
            'invoices.view',
        ]],
        'Receptionist' => [UserRole::Receptionist, [
            'patients.view',
            'patients.create',
            'patients.update',
            'orders.view',
            'reports.view',
            'reports.print',
            'invoices.view',
            'invoices.discount',
            'payments.record',
        ]],
        'LabTechnician' => [UserRole::LabTechnician, [
            'patients.view',
            'orders.view',
            'samples.collect',
            'samples.receive',
            'samples.reject',
            'results.enter',
            'results.approve',
            'results.reject',
            'results.amend',
            'reports.view',
            'reports.print',
            'catalog.manage',
        ]],
        'Manager' => [UserRole::Manager, [
            'patients.view',
            'orders.view',
            'reports.view',
            'reports.print',
            'invoices.view',
            'invoices.discount',
            'invoices.void',
            'finance.view',
            'operations.view',
            'catalog.manage',
            'users.manage',
            'lab.settings.manage',
            'plan.view',
            'audit.view',
        ]],
    ];
}

/**
 * @return array<string, array{0: UserRole, 1: array<int, string>}>
 */
function roleExpectedPermissions(): array
{
    return array_map(
        static fn (array $row): array => [$row[0], $row[1]],
        expectedRolePermissions(),
    );
}

/**
 * @return array<string, array{0: UserRole, 1: Permission, 2: bool}>
 */
function rolePermissionMatrixRows(): array
{
    $rows = [];

    foreach (expectedRolePermissions() as $label => [$role, $expected]) {
        foreach (Permission::cases() as $permission) {
            $rows[$label.' / '.$permission->value] = [
                $role,
                $permission,
                in_array($permission->value, $expected, true),
            ];
        }
    }

    return $rows;
}

dataset('role expected permissions', roleExpectedPermissions());
dataset('role permission matrix', rolePermissionMatrixRows());

test('the users table stores role, owner flag and active flag', function () {
    expect(Schema::hasColumns('users', ['role', 'is_owner', 'is_active']))->toBeTrue();
});

test('permission enum contains exactly the §4 permissions', function () {
    $expected = [
        'patients.view',
        'patients.create',
        'patients.update',
        'orders.view',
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
        'reports.view',
        'reports.print',
        'invoices.view',
        'invoices.discount',
        'invoices.void',
        'payments.record',
        'finance.view',
        'operations.view',
        'catalog.manage',
        'users.manage',
        'lab.settings.manage',
        'plan.view',
        'audit.view',
    ];

    expect(Permission::values())->toBe($expected)
        ->and(array_unique(Permission::values()))->toHaveCount(count(Permission::cases()));
});

test('role permissions implement the §4 matrix', function (UserRole $role, array $expected) {
    $actual = array_map(
        static fn (Permission $permission): string => $permission->value,
        $role->permissions(),
    );

    sort($actual);
    sort($expected);

    expect($actual)->toBe($expected);
})->with('role expected permissions');

test('hasPermission matches the full role x permission matrix', function (UserRole $role, Permission $permission, bool $expected) {
    $user = User::factory()->make([
        'tenant_id' => null,
        'role' => $role,
        'is_owner' => false,
    ]);

    expect($user->hasPermission($permission))->toBe($expected)
        ->and($user->hasPermission($permission->value))->toBe($expected);
})->with('role permission matrix');

test('unknown permission names are denied', function () {
    $user = User::factory()->role(UserRole::Owner)->create();

    expect($user->hasPermission('patients.delete'))->toBeFalse();
});

test('platform admins and users without a role have no tenant permissions', function () {
    $admin = User::factory()->platformAdmin()->create();
    $userWithoutRole = User::factory()->withoutTenant()->create();

    expect($admin->permissions())->toBe([])
        ->and($admin->hasPermission(Permission::PatientsView))->toBeFalse()
        ->and($userWithoutRole->permissions())->toBe([])
        ->and($userWithoutRole->hasPermission(Permission::PatientsView))->toBeFalse();
});

test('platform admins have no tenant permissions even when a role and owner flag are set', function () {
    $admin = User::factory()->platformAdmin()->make([
        'role' => UserRole::Owner,
        'is_owner' => true,
    ]);

    expect($admin->permissions())->toBe([]);
    expect($admin->hasPermission(Permission::UsersManage))->toBeFalse();
});

test('roles expose human readable labels', function () {
    expect(UserRole::Owner->label())->toBe('Laboratory Owner')
        ->and(UserRole::LabTechnician->label())->toBe('Lab Technician')
        ->and(UserRole::values())->toBe(['Owner', 'Doctor', 'Receptionist', 'LabTechnician', 'Manager']);
});
