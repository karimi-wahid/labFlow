<?php

use App\Exceptions\Domain\AuditLogImmutableException;
use App\Exceptions\Tenancy\CrossTenantWriteException;
use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\QueryException;

test('an audit log belongs to its tenant, actor, and subject', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $patient = TenantContext::run($tenant, fn () => Patient::factory()->create());

    $log = TenantContext::run($tenant, fn () => AuditLog::factory()->create([
        'user_id' => $user->id,
        'event' => 'patient.updated',
        'subject_type' => 'patient',
        'subject_id' => $patient->id,
        'description' => 'Patient demographics updated.',
        'properties' => ['old' => ['phone' => '0700000000'], 'new' => ['phone' => '0711111111']],
        'ip' => '203.0.113.5',
    ]));

    expect($log->tenant_id)->toBe($tenant->id)
        ->and($log->tenant->is($tenant))->toBeTrue()
        ->and($log->user?->is($user))->toBeTrue()
        ->and($log->properties)->toBe([
            'old' => ['phone' => '0700000000'],
            'new' => ['phone' => '0711111111'],
        ])
        ->and($log->created_at)->not->toBeNull();

    TenantContext::run($tenant, function () use ($log, $patient): void {
        expect($log->subject?->is($patient))->toBeTrue();
    });
});

test('audit logs are scoped to the active tenant', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $logA = TenantContext::run($tenantA, fn () => AuditLog::factory()->create());
    $logB = TenantContext::run($tenantB, fn () => AuditLog::factory()->create());

    expect(TenantContext::run($tenantA, fn () => AuditLog::query()->pluck('id')->all()))
        ->toBe([$logA->id])
        ->and(TenantContext::run($tenantB, fn () => AuditLog::query()->pluck('id')->all()))
        ->toBe([$logB->id]);

    TenantContext::run($tenantA, function () use ($logA, $logB): void {
        expect(AuditLog::query()->find($logA->id))->not->toBeNull()
            ->and(AuditLog::query()->find($logB->id))->toBeNull();
    });

    expect(fn () => AuditLog::query()->get())
        ->toThrow(TenantNotResolvedException::class)
        ->and(fn () => AuditLog::factory()->create())
        ->toThrow(TenantNotResolvedException::class);
});

test('audit logs cannot be created for a tenant other than the active one', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    TenantContext::run($tenantA, function () use ($tenantB): void {
        $log = AuditLog::factory()->make();
        $log->tenant_id = $tenantB->id;

        expect(fn () => $log->save())->toThrow(CrossTenantWriteException::class);
    });

    expect(TenantContext::run($tenantA, fn () => AuditLog::query()->count()))->toBe(0)
        ->and(TenantContext::run($tenantB, fn () => AuditLog::query()->count()))->toBe(0);
});

test('audit logs reject model mutations', function (Closure $mutate) {
    $tenant = Tenant::factory()->create();

    TenantContext::run($tenant, function () use ($mutate): void {
        $log = AuditLog::factory()->create(['description' => 'Original description']);

        expect(fn () => $mutate($log))->toThrow(AuditLogImmutableException::class);

        $fresh = AuditLog::query()->findOrFail($log->id);

        expect($fresh->description)->toBe('Original description');
    });
})->with([
    'update' => [fn (AuditLog $log) => $log->update(['description' => 'Tampered'])],
    'delete' => [fn (AuditLog $log) => $log->delete()],
]);

test('audit logs reject bulk mutations', function (Closure $mutate) {
    $tenant = Tenant::factory()->create();

    TenantContext::run($tenant, function () use ($mutate): void {
        $log = AuditLog::factory()->create(['description' => 'Original description']);

        expect(fn () => $mutate($log))->toThrow(AuditLogImmutableException::class);

        $fresh = AuditLog::query()->findOrFail($log->id);

        expect($fresh->description)->toBe('Original description');
    });
})->with([
    'update' => [fn (AuditLog $log) => AuditLog::query()->whereKey($log->id)->update(['description' => 'Tampered'])],
    'upsert' => [fn (AuditLog $log) => AuditLog::query()->upsert([['id' => $log->id, 'event' => 'tampered', 'properties' => '[]', 'description' => 'Tampered']], ['id'], ['description'])],
    'increment' => [fn (AuditLog $log) => AuditLog::query()->whereKey($log->id)->increment('subject_id')],
    'decrement' => [fn (AuditLog $log) => AuditLog::query()->whereKey($log->id)->decrement('subject_id')],
    'delete' => [fn (AuditLog $log) => AuditLog::query()->whereKey($log->id)->delete()],
    'force delete' => [fn (AuditLog $log) => AuditLog::query()->whereKey($log->id)->forceDelete()],
    'truncate' => [fn (AuditLog $log) => AuditLog::query()->truncate()],
]);

test('a user who appears in the audit trail cannot be deleted', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create(['tenant_id' => $tenant->id]);

    $log = TenantContext::run($tenant, fn () => AuditLog::factory()->create(['user_id' => $user->id]));

    expect(fn () => $user->delete())->toThrow(QueryException::class);

    expect($user->fresh())->not->toBeNull()
        ->and(TenantContext::run($tenant, fn () => AuditLog::query()->findOrFail($log->id)->user_id))->toBe($user->id);
});
