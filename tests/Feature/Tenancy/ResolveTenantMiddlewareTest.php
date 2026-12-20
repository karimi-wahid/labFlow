<?php

use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'auth'])->get('/_test/tenant-context', function () {
        $context = app(TenantContext::class);

        return response()->json([
            'tenant_id' => $context->tenantId(),
            'tenant_name' => $context->tenant()?->name,
        ]);
    });
});

test('guests are passed through without a tenant context', function () {
    $this->get(route('home'))->assertOk();

    expect(app(TenantContext::class)->hasTenant())->toBeFalse();
});

test('guest requests to protected routes redirect to login', function () {
    $this->get('/_test/tenant-context')->assertRedirect(route('login'));

    expect(app(TenantContext::class)->hasTenant())->toBeFalse();
});

test('tenant users get the tenant context resolved from the authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/_test/tenant-context')
        ->assertOk()
        ->assertJson([
            'tenant_id' => $user->tenant_id,
            'tenant_name' => $user->tenant->name,
        ]);
});

test('platform admins are not given an implicit tenant context', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this->actingAs($admin)
        ->getJson('/_test/tenant-context')
        ->assertOk()
        ->assertJson([
            'tenant_id' => null,
            'tenant_name' => null,
        ]);
});

test('non-admin users without a tenant are logged out and sent to login with an error', function () {
    $user = User::factory()->withoutTenant()->create();

    $response = $this->actingAs($user)->get('/_test/tenant-context');

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => 'Your account is not linked to a laboratory. Please contact support.']);
    $this->assertGuest();
});

test('tenant context is cleared at the start of each request', function () {
    $tenantUser = User::factory()->create();
    $admin = User::factory()->platformAdmin()->create();

    $this->actingAs($tenantUser)
        ->getJson('/_test/tenant-context')
        ->assertOk()
        ->assertJson(['tenant_id' => $tenantUser->tenant_id]);

    expect(app(TenantContext::class)->tenantId())->toBe($tenantUser->tenant_id);

    $this->actingAs($admin)
        ->getJson('/_test/tenant-context')
        ->assertOk()
        ->assertJson(['tenant_id' => null]);

    expect(app(TenantContext::class)->hasTenant())->toBeFalse();
});

test('platform admins must enter a tenant explicitly to query tenant data', function () {
    $tenant = Tenant::factory()->create();
    $patient = TenantContext::run($tenant, fn () => Patient::factory()->create());
    $admin = User::factory()->platformAdmin()->create();

    Route::middleware(['web', 'auth'])->get('/_test/admin-tenant-data/{tenant}', function (Tenant $tenant) {
        return TenantContext::run($tenant->id, fn () => Patient::query()->pluck('id')->all());
    });

    $this->actingAs($admin)
        ->getJson('/_test/admin-tenant-data/'.$tenant->id)
        ->assertOk()
        ->assertExactJson([$patient->id]);

    expect(app(TenantContext::class)->hasTenant())->toBeFalse();
});

test('platform admin requests cannot query tenant data without an explicit context', function () {
    $admin = User::factory()->platformAdmin()->create();

    Route::middleware(['web', 'auth'])->get('/_test/admin-unscoped-patients', function () {
        return Patient::query()->count();
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($admin)->getJson('/_test/admin-unscoped-patients'))
        ->toThrow(TenantNotResolvedException::class);
});
