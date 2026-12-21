<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'auth', 'permission:patients.create'])
        ->get('/_test/permission-patients-create', fn () => response()->json(['ok' => true]));

    Route::middleware(['web', 'auth', 'permission:results.enter'])
        ->get('/_test/permission-results-enter', fn () => response()->json(['ok' => true]));
});

test('users with the required permission can access a permission protected route', function (UserRole $role) {
    $user = User::factory()->role($role)->create();

    $this->actingAs($user)
        ->getJson('/_test/permission-patients-create')
        ->assertOk()
        ->assertExactJson(['ok' => true]);
})->with([
    'owner' => [UserRole::Owner],
    'doctor' => [UserRole::Doctor],
    'receptionist' => [UserRole::Receptionist],
]);

test('users without the required permission are forbidden', function (UserRole $role) {
    $user = User::factory()->role($role)->create();

    $this->actingAs($user)
        ->getJson('/_test/permission-patients-create')
        ->assertForbidden();
})->with([
    'lab technician' => [UserRole::LabTechnician],
    'manager' => [UserRole::Manager],
]);

test('the owner flag does not unlock clinical permissions through middleware', function () {
    $receptionistOwner = User::factory()->create([
        'role' => UserRole::Receptionist,
        'is_owner' => true,
    ]);

    $this->actingAs($receptionistOwner)
        ->getJson('/_test/permission-results-enter')
        ->assertForbidden();
});

test('the owner flag unlocks oversight permissions through middleware', function () {
    Route::middleware(['web', 'auth', 'permission:users.manage'])
        ->get('/_test/permission-users-manage', fn () => response()->json(['ok' => true]));

    $doctorOwner = User::factory()->create([
        'role' => UserRole::Doctor,
        'is_owner' => true,
    ]);

    $this->actingAs($doctorOwner)
        ->getJson('/_test/permission-users-manage')
        ->assertOk();
});

test('guests are redirected to login by the auth middleware', function () {
    $this->get('/_test/permission-patients-create')
        ->assertRedirect(route('login'));
});

test('platform admins do not receive tenant permissions', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this->actingAs($admin)
        ->getJson('/_test/permission-patients-create')
        ->assertForbidden();
});

test('unknown permission names in route middleware fail loudly', function () {
    Route::middleware(['web', 'auth', 'permission:patients.delete'])
        ->get('/_test/permission-unknown', fn () => response()->json(['ok' => true]));

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs(User::factory()->role(UserRole::Owner)->create())
        ->getJson('/_test/permission-unknown'))
        ->toThrow(InvalidArgumentException::class, 'Unknown permission [patients.delete].');
});
