<?php

use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Exceptions\Domain\PlanRoleNotAllowedException;
use App\Exceptions\Tenancy\PlatformAdminTenantException;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

test('tenancy tables exist', function () {
    expect(Schema::hasTable('plans'))->toBeTrue()
        ->and(Schema::hasTable('tenants'))->toBeTrue()
        ->and(Schema::hasTable('patients'))->toBeTrue()
        ->and(Schema::hasTable('orders'))->toBeTrue()
        ->and(Schema::hasTable('order_items'))->toBeTrue()
        ->and(Schema::hasTable('samples'))->toBeTrue()
        ->and(Schema::hasTable('results'))->toBeTrue()
        ->and(Schema::hasTable('invoices'))->toBeTrue()
        ->and(Schema::hasTable('payments'))->toBeTrue()
        ->and(Schema::hasTable('tenant_sequences'))->toBeTrue()
        ->and(Schema::hasTable('audit_logs'))->toBeTrue();
});

test('clinical and billing tables have the expected columns', function (string $table, array $columns) {
    expect(Schema::hasColumns($table, $columns))->toBeTrue();
})->with([
    'order items' => ['order_items', [
        'id', 'tenant_id', 'order_id', 'lab_test_id', 'test_code', 'test_name', 'price_minor',
        'status', 'sample_id', 'result_entered_by', 'result_entered_at', 'reviewed_by',
        'reviewed_at', 'rejection_reason', 'amended_by', 'amended_at', 'amendment_reason',
        'created_at', 'updated_at',
    ]],
    'samples' => ['samples', [
        'id', 'tenant_id', 'order_id', 'sample_code', 'sample_type', 'status', 'collected_by',
        'collected_at', 'received_by', 'received_at', 'rejected_by', 'rejected_at',
        'rejection_reason', 'created_at', 'updated_at',
    ]],
    'results' => ['results', [
        'id', 'tenant_id', 'order_item_id', 'lab_test_component_id', 'value', 'numeric_value',
        'abnormal_flag', 'notes', 'created_at', 'updated_at',
    ]],
    'payments' => ['payments', [
        'id', 'tenant_id', 'invoice_id', 'amount_minor', 'method', 'paid_at', 'reference',
        'note', 'received_by', 'created_at', 'updated_at',
    ]],
]);

test('audit_logs table has the append-only trail fields and no updated_at column', function () {
    expect(Schema::hasColumns('audit_logs', [
        'id',
        'tenant_id',
        'user_id',
        'event',
        'subject_type',
        'subject_id',
        'description',
        'properties',
        'ip',
        'created_at',
    ]))->toBeTrue()
        ->and(Schema::hasColumn('audit_logs', 'updated_at'))->toBeFalse();
});

test('users table has a nullable tenant foreign key and platform admin flag', function () {
    expect(Schema::hasColumns('users', ['tenant_id', 'is_platform_admin']))->toBeTrue();

    $platformAdmin = User::factory()->platformAdmin()->create();

    expect($platformAdmin->tenant_id)->toBeNull()
        ->and($platformAdmin->is_platform_admin)->toBeTrue()
        ->and($platformAdmin->isPlatformAdmin())->toBeTrue();

    $tenantUser = User::factory()->create();

    expect($tenantUser->tenant_id)->toBe($tenantUser->tenant->id)
        ->and($tenantUser->is_platform_admin)->toBeFalse()
        ->and($tenantUser->isPlatformAdmin())->toBeFalse();
});

test('users tenant_id must reference an existing tenant', function () {
    expect(fn () => User::factory()->create(['tenant_id' => 999999, 'role' => null]))
        ->toThrow(QueryException::class);
});

test('a user with a role cannot be saved for a tenant that does not exist', function () {
    expect(fn () => User::factory()->create(['tenant_id' => 999999, 'role' => UserRole::Doctor]))
        ->toThrow(PlanRoleNotAllowedException::class);
});

test('a tenant that still has users cannot be deleted', function () {
    $user = User::factory()->create();

    expect(fn () => $user->tenant->delete())->toThrow(QueryException::class);

    $this->assertModelExists($user->tenant);
    expect($user->fresh()->tenant_id)->toBe($user->tenant_id);
});

test('a platform admin cannot be created inside a tenant', function () {
    $tenant = Tenant::factory()->create();

    expect(fn () => User::factory()->platformAdmin()->create(['tenant_id' => $tenant->id]))
        ->toThrow(PlatformAdminTenantException::class);

    $this->assertDatabaseMissing('users', ['is_platform_admin' => true]);
});

test('a tenant user cannot be promoted to platform admin while keeping the tenant', function () {
    $user = User::factory()->create();

    $user->is_platform_admin = true;

    expect(fn () => $user->save())->toThrow(PlatformAdminTenantException::class);
    expect($user->fresh()->is_platform_admin)->toBeFalse();
});

test('a platform admin cannot hold a tenant role or the owner flag', function (array $attributes) {
    expect(fn () => User::factory()->platformAdmin()->create($attributes))
        ->toThrow(PlatformAdminTenantException::class, 'A platform admin cannot hold a tenant role or the owner flag.');

    $this->assertDatabaseMissing('users', ['is_platform_admin' => true]);
})->with([
    'with a role' => [['role' => UserRole::Doctor]],
    'with the owner flag' => [['is_owner' => true]],
]);

test('tenants belong to plans and cast their status', function () {
    $plan = Plan::factory()->create();
    $tenant = Tenant::factory()->for($plan)->create();

    expect($tenant->plan->is($plan))->toBeTrue()
        ->and($plan->tenants()->whereKey($tenant->id)->exists())->toBeTrue()
        ->and($tenant->status)->toBe(TenantStatus::Active)
        ->and(Tenant::factory()->suspended()->create()->status)->toBe(TenantStatus::Suspended);
});
