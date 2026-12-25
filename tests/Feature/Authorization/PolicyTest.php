<?php

use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\LabTest;
use App\Models\Order;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\TestCategory;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Gate;

function userInTenant(Tenant $tenant, UserRole $role, bool $isOwner = false): User
{
    return User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => $role,
        'is_owner' => $isOwner,
    ]);
}

test('test category policy maps abilities to permissions', function (UserRole $role, bool $canManage) {
    $tenant = Tenant::factory()->forRole($role)->create();
    $user = userInTenant($tenant, $role);
    $category = TenantContext::run($tenant, fn () => TestCategory::factory()->create());

    expect(Gate::forUser($user)->allows('viewAny', TestCategory::class))->toBe($canManage)
        ->and(Gate::forUser($user)->allows('view', $category))->toBe($canManage)
        ->and(Gate::forUser($user)->allows('create', TestCategory::class))->toBe($canManage)
        ->and(Gate::forUser($user)->allows('update', $category))->toBe($canManage)
        ->and(Gate::forUser($user)->allows('delete', $category))->toBe($canManage);
})->with([
    'owner' => [UserRole::Owner, true],
    'doctor' => [UserRole::Doctor, false],
    'receptionist' => [UserRole::Receptionist, false],
    'lab technician' => [UserRole::LabTechnician, true],
    'manager' => [UserRole::Manager, true],
]);

test('test category policy denies records owned by another tenant', function () {
    $tenantA = Tenant::factory()->forRole(UserRole::Manager)->create();
    $tenantB = Tenant::factory()->create();
    $manager = userInTenant($tenantA, UserRole::Manager);
    $category = TenantContext::run($tenantB, fn () => TestCategory::factory()->create());

    expect(Gate::forUser($manager)->allows('view', $category))->toBeFalse()
        ->and(Gate::forUser($manager)->allows('update', $category))->toBeFalse()
        ->and(Gate::forUser($manager)->allows('delete', $category))->toBeFalse();
});

test('lab test policy maps abilities to permissions', function (UserRole $role, bool $canManage) {
    $tenant = Tenant::factory()->forRole($role)->create();
    $user = userInTenant($tenant, $role);
    $labTest = TenantContext::run($tenant, fn () => LabTest::factory()->create());

    expect(Gate::forUser($user)->allows('viewAny', LabTest::class))->toBe($canManage)
        ->and(Gate::forUser($user)->allows('view', $labTest))->toBe($canManage)
        ->and(Gate::forUser($user)->allows('create', LabTest::class))->toBe($canManage)
        ->and(Gate::forUser($user)->allows('update', $labTest))->toBe($canManage)
        ->and(Gate::forUser($user)->allows('delete', $labTest))->toBeFalse();
})->with([
    'owner' => [UserRole::Owner, true],
    'doctor' => [UserRole::Doctor, false],
    'receptionist' => [UserRole::Receptionist, false],
    'lab technician' => [UserRole::LabTechnician, true],
    'manager' => [UserRole::Manager, true],
]);

test('lab test policy denies records owned by another tenant', function () {
    $tenantA = Tenant::factory()->forRole(UserRole::Manager)->create();
    $tenantB = Tenant::factory()->create();
    $manager = userInTenant($tenantA, UserRole::Manager);
    $labTest = TenantContext::run($tenantB, fn () => LabTest::factory()->create());

    expect(Gate::forUser($manager)->allows('view', $labTest))->toBeFalse()
        ->and(Gate::forUser($manager)->allows('update', $labTest))->toBeFalse()
        ->and(Gate::forUser($manager)->allows('delete', $labTest))->toBeFalse();
});

test('patient policy maps abilities to permissions', function (UserRole $role, bool $canView, bool $canCreate, bool $canUpdate) {
    $tenant = Tenant::factory()->forRole($role)->create();
    $user = userInTenant($tenant, $role);
    $patient = TenantContext::run($tenant, fn () => Patient::factory()->create());

    expect(Gate::forUser($user)->allows('viewAny', Patient::class))->toBe($canView)
        ->and(Gate::forUser($user)->allows('view', $patient))->toBe($canView)
        ->and(Gate::forUser($user)->allows('create', Patient::class))->toBe($canCreate)
        ->and(Gate::forUser($user)->allows('update', $patient))->toBe($canUpdate)
        ->and(Gate::forUser($user)->allows('delete', $patient))->toBeFalse();
})->with([
    'owner' => [UserRole::Owner, true, true, true],
    'doctor' => [UserRole::Doctor, true, true, true],
    'receptionist' => [UserRole::Receptionist, true, true, true],
    'lab technician' => [UserRole::LabTechnician, true, false, false],
    'manager' => [UserRole::Manager, true, false, false],
]);

test('order policy maps abilities to permissions', function (UserRole $role, bool $canView, bool $canCreate, bool $canUpdate, bool $canCancel) {
    $tenant = Tenant::factory()->forRole($role)->create();
    $user = userInTenant($tenant, $role);
    $order = TenantContext::run($tenant, fn () => Order::factory()->create());

    expect(Gate::forUser($user)->allows('viewAny', Order::class))->toBe($canView)
        ->and(Gate::forUser($user)->allows('view', $order))->toBe($canView)
        ->and(Gate::forUser($user)->allows('create', Order::class))->toBe($canCreate)
        ->and(Gate::forUser($user)->allows('update', $order))->toBe($canUpdate)
        ->and(Gate::forUser($user)->allows('cancel', $order))->toBe($canCancel)
        ->and(Gate::forUser($user)->allows('delete', $order))->toBeFalse();
})->with([
    'owner' => [UserRole::Owner, true, true, true, true],
    'doctor' => [UserRole::Doctor, true, true, true, true],
    'receptionist' => [UserRole::Receptionist, true, false, false, false],
    'lab technician' => [UserRole::LabTechnician, true, false, false, false],
    'manager' => [UserRole::Manager, true, false, false, false],
]);

test('invoice policy maps abilities to permissions', function (UserRole $role, bool $canView, bool $canDiscount, bool $canVoid, bool $canRecordPayment) {
    $tenant = Tenant::factory()->forRole($role)->create();
    $user = userInTenant($tenant, $role);
    $invoice = TenantContext::run($tenant, fn () => Invoice::factory()->create());

    expect(Gate::forUser($user)->allows('viewAny', Invoice::class))->toBe($canView)
        ->and(Gate::forUser($user)->allows('view', $invoice))->toBe($canView)
        ->and(Gate::forUser($user)->allows('discount', $invoice))->toBe($canDiscount)
        ->and(Gate::forUser($user)->allows('void', $invoice))->toBe($canVoid)
        ->and(Gate::forUser($user)->allows('recordPayment', $invoice))->toBe($canRecordPayment)
        ->and(Gate::forUser($user)->allows('delete', $invoice))->toBeFalse();
})->with([
    'owner' => [UserRole::Owner, true, true, true, true],
    'doctor' => [UserRole::Doctor, true, false, false, false],
    'receptionist' => [UserRole::Receptionist, true, true, false, true],
    'lab technician' => [UserRole::LabTechnician, false, false, false, false],
    'manager' => [UserRole::Manager, true, true, true, false],
]);

test('policies deny access to records owned by another tenant', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $doctor = userInTenant($tenantA, UserRole::Doctor);
    $patient = TenantContext::run($tenantB, fn () => Patient::factory()->create());
    $order = TenantContext::run($tenantB, fn () => Order::factory()->create());
    $invoice = TenantContext::run($tenantB, fn () => Invoice::factory()->create());

    expect(Gate::forUser($doctor)->allows('view', $patient))->toBeFalse()
        ->and(Gate::forUser($doctor)->allows('update', $patient))->toBeFalse()
        ->and(Gate::forUser($doctor)->allows('view', $order))->toBeFalse()
        ->and(Gate::forUser($doctor)->allows('update', $order))->toBeFalse()
        ->and(Gate::forUser($doctor)->allows('cancel', $order))->toBeFalse()
        ->and(Gate::forUser($doctor)->allows('view', $invoice))->toBeFalse();
});

test('the owner flag extends invoice oversight abilities without granting clinical entry', function () {
    $tenant = Tenant::factory()->create();
    $doctorOwner = userInTenant($tenant, UserRole::Doctor, isOwner: true);
    $invoice = TenantContext::run($tenant, fn () => Invoice::factory()->create());
    $category = TenantContext::run($tenant, fn () => TestCategory::factory()->create());
    $labTest = TenantContext::run($tenant, fn () => LabTest::factory()->create());

    expect(Gate::forUser($doctorOwner)->allows('discount', $invoice))->toBeTrue()
        ->and(Gate::forUser($doctorOwner)->allows('void', $invoice))->toBeTrue()
        ->and(Gate::forUser($doctorOwner)->allows('recordPayment', $invoice))->toBeTrue()
        ->and(Gate::forUser($doctorOwner)->allows('viewAny', TestCategory::class))->toBeTrue()
        ->and(Gate::forUser($doctorOwner)->allows('update', $category))->toBeTrue()
        ->and(Gate::forUser($doctorOwner)->allows('viewAny', LabTest::class))->toBeTrue()
        ->and(Gate::forUser($doctorOwner)->allows('update', $labTest))->toBeTrue()
        ->and($doctorOwner->hasPermission('results.enter'))->toBeFalse();
});

test('platform admins have no tenant policy access', function () {
    $tenant = Tenant::factory()->create();
    $patient = TenantContext::run($tenant, fn () => Patient::factory()->create());
    $category = TenantContext::run($tenant, fn () => TestCategory::factory()->create());
    $labTest = TenantContext::run($tenant, fn () => LabTest::factory()->create());
    $admin = User::factory()->platformAdmin()->create();

    expect(Gate::forUser($admin)->allows('viewAny', Patient::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('view', $patient))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('viewAny', TestCategory::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('create', TestCategory::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('view', $category))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('update', $category))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $category))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('viewAny', LabTest::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('create', LabTest::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('view', $labTest))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('update', $labTest))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $labTest))->toBeFalse();
});
