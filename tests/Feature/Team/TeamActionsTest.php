<?php

use App\Actions\Team\ChangeUserRole;
use App\Actions\Team\CreateUser;
use App\Actions\Team\ReactivateUser;
use App\Enums\UserRole;
use App\Exceptions\Domain\PlanRoleNotAllowedException;
use App\Exceptions\Domain\SeatLimitReachedException;
use App\Exceptions\Domain\UserCannotBeReactivatedException;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\Hash;

function teamTestTenant(string $slug): Tenant
{
    (new PlanSeeder)->run();

    return Tenant::factory()->create([
        'plan_id' => Plan::query()->where('slug', $slug)->firstOrFail()->id,
    ]);
}

function teamTestUser(Tenant $tenant, UserRole $role, bool $isActive = true): User
{
    return User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => $role,
        'is_active' => $isActive,
    ]);
}

test('create user action adds an active user within the plan entitlements', function (string $slug, UserRole $role) {
    $tenant = teamTestTenant($slug);

    $user = app(CreateUser::class)->handle(
        $tenant,
        'New Staff',
        'new.staff@example.test',
        'secret-password',
        $role,
    );

    expect($user->exists)->toBeTrue()
        ->and($user->tenant_id)->toBe($tenant->id)
        ->and($user->role)->toBe($role)
        ->and($user->is_active)->toBeTrue()
        ->and($user->is_owner)->toBeFalse()
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'tenant_id' => $tenant->id,
        'role' => $role->value,
        'is_active' => true,
    ]);
})->with([
    'basic doctor' => ['basic', UserRole::Doctor],
    'basic lab technician' => ['basic', UserRole::LabTechnician],
    'standard receptionist' => ['standard', UserRole::Receptionist],
    'professional manager' => ['professional', UserRole::Manager],
]);

test('create user action rejects roles the plan does not allow', function (string $slug, UserRole $role) {
    $tenant = teamTestTenant($slug);

    expect(fn () => app(CreateUser::class)->handle(
        $tenant,
        'New Staff',
        'new.staff@example.test',
        'secret-password',
        $role,
    ))->toThrow(PlanRoleNotAllowedException::class, sprintf(
        'The [%s] role is not allowed on this laboratory\'s plan.',
        $role->value,
    ));

    expect(User::query()->where('tenant_id', $tenant->id)->count())->toBe(0);
})->with([
    'basic receptionist' => ['basic', UserRole::Receptionist],
    'basic manager' => ['basic', UserRole::Manager],
    'basic owner' => ['basic', UserRole::Owner],
    'standard manager' => ['standard', UserRole::Manager],
    'standard owner' => ['standard', UserRole::Owner],
    'professional owner' => ['professional', UserRole::Owner],
    'solo doctor' => ['solo', UserRole::Doctor],
]);

test('create user action enforces each plan seat limit', function (string $slug, UserRole $role, int $seats) {
    $tenant = teamTestTenant($slug);

    for ($index = 1; $index <= $seats; $index++) {
        teamTestUser($tenant, $role);
    }

    expect(fn () => app(CreateUser::class)->handle(
        $tenant,
        'Overflow Staff',
        'overflow@example.test',
        'secret-password',
        $role,
    ))->toThrow(SeatLimitReachedException::class);

    expect(User::query()->where('tenant_id', $tenant->id)->count())->toBe($seats)
        ->and(User::query()->where('email', 'overflow@example.test')->exists())->toBeFalse();
})->with([
    'basic' => ['basic', UserRole::Doctor, 2],
    'standard' => ['standard', UserRole::Doctor, 3],
    'professional' => ['professional', UserRole::Doctor, 4],
]);

test('create user action rejects solo tenants even though the plan allows Owner', function () {
    $tenant = teamTestTenant('solo');

    expect(fn () => app(CreateUser::class)->handle(
        $tenant,
        'Second Owner',
        'owner2@example.test',
        'secret-password',
        UserRole::Owner,
    ))->toThrow(SeatLimitReachedException::class, 'Solo laboratories cannot add users. Upgrade the plan to add staff.');

    expect(User::query()->where('tenant_id', $tenant->id)->count())->toBe(0);
});

test('create user action lets a deactivated user not occupy a seat', function () {
    $tenant = teamTestTenant('basic');

    teamTestUser($tenant, UserRole::Doctor);
    teamTestUser($tenant, UserRole::LabTechnician, isActive: false);

    $user = app(CreateUser::class)->handle(
        $tenant,
        'Replacement Tech',
        'replacement@example.test',
        'secret-password',
        UserRole::LabTechnician,
    );

    expect($tenant->activeUsersCount())->toBe(2)
        ->and($user->is_active)->toBeTrue();
});

test('change user role action updates the role when the plan allows it', function () {
    $tenant = teamTestTenant('basic');
    $user = teamTestUser($tenant, UserRole::Doctor);

    $updated = app(ChangeUserRole::class)->handle($user, UserRole::LabTechnician);

    expect($updated->role)->toBe(UserRole::LabTechnician)
        ->and($user->fresh()->role)->toBe(UserRole::LabTechnician);
});

test('change user role action rejects roles the plan does not allow', function (string $slug, UserRole $currentRole, UserRole $targetRole) {
    $tenant = teamTestTenant($slug);
    $user = teamTestUser($tenant, $currentRole);

    expect(fn () => app(ChangeUserRole::class)->handle($user, $targetRole))
        ->toThrow(PlanRoleNotAllowedException::class, sprintf(
            'The [%s] role is not allowed on this laboratory\'s plan.',
            $targetRole->value,
        ));

    expect($user->fresh()->role)->toBe($currentRole);
})->with([
    'basic doctor to receptionist' => ['basic', UserRole::Doctor, UserRole::Receptionist],
    'standard receptionist to manager' => ['standard', UserRole::Receptionist, UserRole::Manager],
    'professional doctor to owner' => ['professional', UserRole::Doctor, UserRole::Owner],
]);

test('reactivate user action enforces the seat limit', function () {
    $tenant = teamTestTenant('basic');

    $activeDoctor = teamTestUser($tenant, UserRole::Doctor);
    teamTestUser($tenant, UserRole::LabTechnician);
    $inactive = teamTestUser($tenant, UserRole::LabTechnician, isActive: false);

    expect(fn () => app(ReactivateUser::class)->handle($inactive))
        ->toThrow(SeatLimitReachedException::class);

    expect($inactive->fresh()->is_active)->toBeFalse();

    $activeDoctor->is_active = false;
    $activeDoctor->save();

    $reactivated = app(ReactivateUser::class)->handle($inactive);

    expect($reactivated->is_active)->toBeTrue()
        ->and($inactive->fresh()->is_active)->toBeTrue()
        ->and($tenant->activeUsersCount())->toBe(2);
});

test('reactivate user action rejects a role the plan no longer allows', function () {
    $tenant = teamTestTenant('basic');
    $inactive = teamTestUser($tenant, UserRole::Doctor, isActive: false);

    Plan::query()->whereKey($tenant->plan_id)->update([
        'allowed_roles' => json_encode([UserRole::LabTechnician->value]),
    ]);

    expect(fn () => app(ReactivateUser::class)->handle($inactive))
        ->toThrow(PlanRoleNotAllowedException::class, 'The [Doctor] role is not allowed on this laboratory\'s plan.');

    expect($inactive->fresh()->is_active)->toBeFalse();
});

test('reactivate user action rejects a user without a laboratory or a role', function (User $inactive, string $message) {
    expect(fn () => app(ReactivateUser::class)->handle($inactive))
        ->toThrow(UserCannotBeReactivatedException::class, $message);

    expect($inactive->fresh()->is_active)->toBeFalse();
})->with([
    'without a laboratory' => [
        fn () => User::factory()->withoutTenant()->create(['is_active' => false]),
        'A user without a laboratory cannot be reactivated.',
    ],
    'without a role' => [
        fn () => User::factory()->create(['tenant_id' => teamTestTenant('basic')->id, 'role' => null, 'is_active' => false]),
        'A user without a role cannot be reactivated on a laboratory plan.',
    ],
]);

test('reactivate user action leaves an already active user untouched', function () {
    $tenant = teamTestTenant('solo');
    $owner = teamTestUser($tenant, UserRole::Owner);

    $result = app(ReactivateUser::class)->handle($owner);

    expect($result->is($owner))->toBeTrue()
        ->and($owner->fresh()->is_active)->toBeTrue();
});
