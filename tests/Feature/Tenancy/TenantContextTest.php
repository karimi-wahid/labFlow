<?php

use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;

test('tenant context is bound as a scoped singleton', function () {
    expect(app(TenantContext::class))->toBe(app(TenantContext::class))
        ->and(app(TenantContext::class)->hasTenant())->toBeFalse()
        ->and(app(TenantContext::class)->tenant())->toBeNull()
        ->and(app(TenantContext::class)->tenantId())->toBeNull();
});

test('tenant context can be set and cleared', function () {
    $tenant = Tenant::factory()->create();
    $context = app(TenantContext::class);

    $context->setTenant($tenant);

    expect($context->hasTenant())->toBeTrue()
        ->and($context->tenant()?->is($tenant))->toBeTrue()
        ->and($context->tenantId())->toBe($tenant->id);

    $context->setTenant($tenant->id);

    expect($context->tenantId())->toBe($tenant->id);

    $context->clear();

    expect($context->hasTenant())->toBeFalse()
        ->and($context->tenant())->toBeNull()
        ->and($context->tenantId())->toBeNull();
});

test('setting an unknown tenant id fails', function () {
    expect(fn () => app(TenantContext::class)->setTenant(999999))
        ->toThrow(ModelNotFoundException::class);
});

test('run executes the callback within the tenant context and restores the previous context', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $context = app(TenantContext::class);

    $result = TenantContext::run($tenantA, function () use ($context, $tenantA, $tenantB) {
        expect($context->tenantId())->toBe($tenantA->id);

        $nested = TenantContext::run($tenantB->id, fn () => $context->tenantId());

        expect($nested)->toBe($tenantB->id)
            ->and($context->tenantId())->toBe($tenantA->id);

        return 'done';
    });

    expect($result)->toBe('done')
        ->and($context->hasTenant())->toBeFalse();
});

test('run restores the previous context when the callback throws', function () {
    $tenant = Tenant::factory()->create();
    $context = app(TenantContext::class);

    expect(fn () => TenantContext::run($tenant, function () {
        throw new RuntimeException('boom');
    }))->toThrow(RuntimeException::class, 'boom');

    expect($context->hasTenant())->toBeFalse();
});

test('run restores an outer tenant context after an inner failure', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $context = app(TenantContext::class);

    $context->setTenant($tenantA);

    expect(fn () => TenantContext::run($tenantB, function () {
        throw new RuntimeException('boom');
    }))->toThrow(RuntimeException::class);

    expect($context->tenantId())->toBe($tenantA->id);
});
