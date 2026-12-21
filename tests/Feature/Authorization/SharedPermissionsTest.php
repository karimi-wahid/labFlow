<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

dataset('shared permission roles', [
    'owner' => [UserRole::Owner, false],
    'doctor' => [UserRole::Doctor, false],
    'receptionist' => [UserRole::Receptionist, false],
    'lab technician' => [UserRole::LabTechnician, false],
    'manager' => [UserRole::Manager, false],
    'doctor with owner flag' => [UserRole::Doctor, true],
    'manager with owner flag' => [UserRole::Manager, true],
]);

test('shared auth user exposes the same permissions as the backend engine', function (UserRole $role, bool $isOwner) {
    $user = User::factory()->create([
        'role' => $role,
        'is_owner' => $isOwner,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.id', $user->id)
            ->where('auth.user.role', $role->value)
            ->where('auth.user.role_label', $role->label())
            ->where('auth.user.is_owner', $isOwner)
            ->where('auth.user.permissions', $user->permissionValues())
        );
})->with('shared permission roles');

test('shared owner flag permissions include oversight but not clinical entry', function () {
    $owner = User::factory()->create([
        'role' => UserRole::Doctor,
        'is_owner' => true,
    ]);

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.permissions', fn ($permissions) => $permissions->contains('users.manage')
                && $permissions->contains('invoices.void')
                && ! $permissions->contains('results.enter'))
        );
});

test('platform admins share an empty permission list and no role', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.role', null)
            ->where('auth.user.role_label', null)
            ->where('auth.user.is_platform_admin', true)
            ->where('auth.user.permissions', [])
        );
});
