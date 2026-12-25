<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('navigation is filtered by permission and plan for each role', function (UserRole $role, bool $isOwner, array $expectedKeys) {
    $user = User::factory()->create([
        'role' => $role,
        'is_owner' => $isOwner,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation', function ($items) use ($expectedKeys) {
                $items = collect($items);

                return $items->pluck('key')->all() === $expectedKeys
                    && $items->every(fn (array $item): bool => array_keys($item) === ['key', 'title', 'href', 'icon']);
            })
            ->where('navigation.0', [
                'key' => 'dashboard',
                'title' => 'Dashboard',
                'href' => route('dashboard', absolute: false),
                'icon' => 'dashboard',
            ])
        );
})->with([
    'solo owner' => [
        UserRole::Owner,
        true,
        ['dashboard', 'patients', 'orders', 'samples', 'lab-worklist', 'reviews', 'catalog'],
    ],
    'doctor' => [
        UserRole::Doctor,
        false,
        ['dashboard', 'patients', 'orders', 'samples', 'reviews'],
    ],
    'receptionist' => [
        UserRole::Receptionist,
        false,
        ['dashboard', 'patients', 'orders'],
    ],
    'lab technician' => [
        UserRole::LabTechnician,
        false,
        ['dashboard', 'patients', 'orders', 'samples', 'lab-worklist', 'reviews', 'catalog'],
    ],
    'manager' => [
        UserRole::Manager,
        false,
        ['dashboard', 'patients', 'orders', 'catalog', 'team'],
    ],
]);

test('a multi-user owner sees the team item allowed by the plan', function () {
    $owner = User::factory()->create([
        'role' => UserRole::Doctor,
        'is_owner' => true,
    ]);

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation', fn ($items) => collect($items)->pluck('key')->all() === [
                'dashboard',
                'patients',
                'orders',
                'samples',
                'reviews',
                'catalog',
                'team',
            ])
        );
});

test('plan page is available to users with plan.view', function (UserRole $role, bool $isOwner) {
    $user = User::factory()->create([
        'role' => $role,
        'is_owner' => $isOwner,
    ]);

    $this->actingAs($user)
        ->get(route('plan'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('plan'));
})->with([
    'solo owner' => [UserRole::Owner, true],
    'manager' => [UserRole::Manager, false],
]);

test('plan page is forbidden without plan.view', function (UserRole $role) {
    $user = User::factory()->role($role)->create();

    $this->actingAs($user)
        ->get(route('plan'))
        ->assertForbidden();
})->with([
    'doctor' => [UserRole::Doctor],
    'receptionist' => [UserRole::Receptionist],
    'lab technician' => [UserRole::LabTechnician],
]);

test('shell placeholder routes enforce their permissions', function (string $routeName, UserRole $allowedRole, UserRole $deniedRole) {
    $allowed = User::factory()->role($allowedRole)->create();
    $denied = User::factory()->role($deniedRole)->create();

    $this->actingAs($allowed)
        ->get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('placeholder'));

    $this->actingAs($denied)
        ->get(route($routeName))
        ->assertForbidden();
})->with([
    'samples' => ['samples.index', UserRole::Doctor, UserRole::Receptionist],
    'lab worklist' => ['lab.worklist', UserRole::LabTechnician, UserRole::Doctor],
    'reviews' => ['reviews.index', UserRole::Doctor, UserRole::Manager],
    'team' => ['team.index', UserRole::Manager, UserRole::Doctor],
]);

test('platform admins are forbidden from tenant-only shell routes', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this->actingAs($admin);

    foreach (['plan', 'patients.index', 'orders.index', 'samples.index', 'lab.worklist', 'catalog.categories.index', 'catalog.tests.index', 'reviews.index', 'team.index'] as $routeName) {
        $this->get(route($routeName))->assertForbidden();
    }
});
