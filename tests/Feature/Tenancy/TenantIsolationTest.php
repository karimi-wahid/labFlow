<?php

use App\Enums\PaymentMethod;
use App\Exceptions\Tenancy\CrossTenantWriteException;
use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Models\Invoice;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Result;
use App\Models\Sample;
use App\Models\Tenant;
use App\Models\TenantSequence;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;

/**
 * @return array<string, mixed>
 */
function tenantModelAttributes(string $modelClass): array
{
    return match ($modelClass) {
        Patient::class => [
            'patient_code' => 'PAT-000001',
            'full_name' => 'Ahmad',
        ],
        Order::class => [
            'order_number' => 'ORD-000001',
            'patient_id' => Patient::factory()->create()->id,
        ],
        OrderItem::class => [
            'order_id' => Order::factory()->create()->id,
            'lab_test_id' => LabTest::factory()->create()->id,
            'test_code' => 'TEST1',
            'test_name' => 'Test One',
            'price_minor' => 1000,
        ],
        Sample::class => [
            'order_id' => Order::factory()->create()->id,
            'sample_code' => 'SMP-000001',
            'sample_type' => 'blood',
        ],
        Result::class => [
            'order_item_id' => OrderItem::factory()->create()->id,
            'lab_test_component_id' => LabTestComponent::factory()->create()->id,
            'value' => '5.0',
        ],
        Invoice::class => [
            'invoice_number' => 'INV-000001',
            'order_id' => Order::factory()->create()->id,
        ],
        Payment::class => [
            'invoice_id' => Invoice::factory()->create()->id,
            'amount_minor' => 1000,
            'method' => PaymentMethod::Cash->value,
            'paid_at' => '2026-12-23',
        ],
        TenantSequence::class => [
            'key' => 'ORD',
            'next_number' => 1,
        ],
    };
}

/**
 * @return array<string, mixed>
 */
function tenantModelUpdates(string $modelClass): array
{
    return match ($modelClass) {
        Patient::class => ['full_name' => 'Changed'],
        Order::class => ['clinical_notes' => 'Changed'],
        OrderItem::class => ['test_name' => 'Changed'],
        Sample::class => ['rejection_reason' => 'Changed'],
        Result::class => ['value' => 'Changed'],
        Invoice::class => ['void_reason' => 'Changed'],
        Payment::class => ['note' => 'Changed'],
        TenantSequence::class => ['next_number' => 5],
    };
}

dataset('tenant owned models', [
    'patient' => [Patient::class],
    'order' => [Order::class],
    'order item' => [OrderItem::class],
    'sample' => [Sample::class],
    'result' => [Result::class],
    'invoice' => [Invoice::class],
    'payment' => [Payment::class],
    'tenant sequence' => [TenantSequence::class],
]);

test('tenant models throw when queried without a tenant context', function (string $modelClass) {
    expect(fn () => $modelClass::query()->get())
        ->toThrow(TenantNotResolvedException::class);
})->with('tenant owned models');

test('tenant models throw when created without a tenant context', function (string $modelClass) {
    expect(fn () => $modelClass::factory()->create())
        ->toThrow(TenantNotResolvedException::class);
})->with('tenant owned models');

test('creating a tenant model fills tenant_id from the active tenant context', function (string $modelClass) {
    $tenantA = Tenant::factory()->create();

    $record = TenantContext::run($tenantA, fn () => $modelClass::create(tenantModelAttributes($modelClass)));

    expect($record->tenant_id)->toBe($tenantA->id)
        ->and($record->tenant->is($tenantA))->toBeTrue();
})->with('tenant owned models');

test('tenant_id cannot be mass assigned on create', function (string $modelClass) {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $record = TenantContext::run($tenantA, fn () => $modelClass::create([
        ...tenantModelAttributes($modelClass),
        'tenant_id' => $tenantB->id,
    ]));

    expect($record->tenant_id)->toBe($tenantA->id);
})->with('tenant owned models');

test('setting a different tenant_id explicitly on create is rejected', function (string $modelClass) {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    TenantContext::run($tenantA, function () use ($modelClass, $tenantB) {
        $record = new $modelClass(tenantModelAttributes($modelClass));
        $record->tenant_id = $tenantB->id;

        expect(fn () => $record->save())->toThrow(CrossTenantWriteException::class);
    });
})->with('tenant owned models');

test('list queries only return records for the active tenant', function (string $modelClass) {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $recordA = TenantContext::run($tenantA, fn () => $modelClass::factory()->create());
    $recordB = TenantContext::run($tenantB, fn () => $modelClass::factory()->create());

    $idsForA = TenantContext::run($tenantA, fn () => $modelClass::query()->pluck('id')->all());
    $idsForB = TenantContext::run($tenantB, fn () => $modelClass::query()->pluck('id')->all());

    expect($idsForA)->toBe([$recordA->id])
        ->and($idsForB)->toBe([$recordB->id]);
})->with('tenant owned models');

test('records from another tenant are not found by primary key', function (string $modelClass) {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $recordA = TenantContext::run($tenantA, fn () => $modelClass::factory()->create());
    $recordB = TenantContext::run($tenantB, fn () => $modelClass::factory()->create());

    TenantContext::run($tenantA, function () use ($modelClass, $recordA, $recordB) {
        expect($modelClass::find($recordA->id)?->id)->toBe($recordA->id)
            ->and($modelClass::find($recordB->id))->toBeNull();

        expect(fn () => $modelClass::findOrFail($recordB->id))
            ->toThrow(ModelNotFoundException::class);
    });
})->with('tenant owned models');

test('records can be updated within their own tenant context', function (string $modelClass) {
    $tenant = Tenant::factory()->create();
    $record = TenantContext::run($tenant, fn () => $modelClass::factory()->create());

    TenantContext::run($tenant, fn () => $record->update(tenantModelUpdates($modelClass)));

    $fresh = TenantContext::run($tenant, fn () => $record->fresh());

    foreach (tenantModelUpdates($modelClass) as $column => $value) {
        expect($fresh->getAttribute($column))->toBe($value);
    }
})->with('tenant owned models');

test('update queries cannot modify records from another tenant', function (string $modelClass) {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    TenantContext::run($tenantA, fn () => $modelClass::factory()->create());
    $recordB = TenantContext::run($tenantB, fn () => $modelClass::factory()->create());

    $updates = tenantModelUpdates($modelClass);

    $affected = TenantContext::run($tenantA, fn () => $modelClass::query()->whereKey($recordB->id)->update($updates));

    expect($affected)->toBe(0);

    TenantContext::run($tenantB, function () use ($recordB, $updates) {
        $fresh = $recordB->fresh();

        foreach ($updates as $column => $value) {
            expect($fresh->getAttribute($column))->not->toBe($value);
        }
    });
})->with('tenant owned models');

test('updating a model loaded from another tenant is rejected', function (string $modelClass) {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $recordB = TenantContext::run($tenantB, fn () => $modelClass::factory()->create());
    $loadedB = TenantContext::run($tenantB, fn () => $modelClass::findOrFail($recordB->id));

    $updates = tenantModelUpdates($modelClass);

    TenantContext::run($tenantA, function () use ($loadedB, $updates) {
        expect(fn () => $loadedB->update($updates))->toThrow(CrossTenantWriteException::class);
    });

    TenantContext::run($tenantB, function () use ($recordB, $updates) {
        $fresh = $recordB->fresh();

        foreach ($updates as $column => $value) {
            expect($fresh->getAttribute($column))->not->toBe($value);
        }
    });
})->with('tenant owned models');

test('tenant_id cannot be reassigned on update', function (string $modelClass) {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $record = TenantContext::run($tenantA, fn () => $modelClass::factory()->create());

    TenantContext::run($tenantA, function () use ($record, $tenantB) {
        $record->tenant_id = $tenantB->id;

        expect(fn () => $record->save())->toThrow(CrossTenantWriteException::class);
    });

    $fresh = TenantContext::run($tenantA, fn () => $record->fresh());

    expect($fresh->tenant_id)->toBe($tenantA->id);
})->with('tenant owned models');

test('records can be deleted within their own tenant context', function (string $modelClass) {
    $tenant = Tenant::factory()->create();
    $record = TenantContext::run($tenant, fn () => $modelClass::factory()->create());

    $deleted = TenantContext::run($tenant, fn () => $modelClass::findOrFail($record->id)->delete());

    expect($deleted)->toBeTrue();

    TenantContext::run($tenant, function () use ($modelClass, $record) {
        expect($modelClass::find($record->id))->toBeNull();
    });
})->with('tenant owned models');

test('delete queries cannot remove records from another tenant', function (string $modelClass) {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    TenantContext::run($tenantA, fn () => $modelClass::factory()->create());
    $recordB = TenantContext::run($tenantB, fn () => $modelClass::factory()->create());

    $deleted = TenantContext::run($tenantA, fn () => $modelClass::query()->whereKey($recordB->id)->delete());

    expect($deleted)->toBe(0);

    TenantContext::run($tenantB, function () use ($recordB) {
        expect($recordB->fresh())->not->toBeNull();
    });
})->with('tenant owned models');

test('deleting a model loaded from another tenant is rejected', function (string $modelClass) {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $recordB = TenantContext::run($tenantB, fn () => $modelClass::factory()->create());
    $loadedB = TenantContext::run($tenantB, fn () => $modelClass::findOrFail($recordB->id));

    TenantContext::run($tenantA, function () use ($loadedB) {
        expect(fn () => $loadedB->delete())->toThrow(CrossTenantWriteException::class);
    });

    TenantContext::run($tenantB, function () use ($recordB) {
        expect($recordB->fresh())->not->toBeNull();
    });
})->with('tenant owned models');

test('records cannot reference a parent record owned by another tenant', function (string $modelClass, string $parentClass, string $foreignKey) {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $parentB = TenantContext::run($tenantB, fn () => $parentClass::factory()->create());

    expect(fn () => TenantContext::run($tenantA, fn () => $modelClass::factory()->create([$foreignKey => $parentB->id])))
        ->toThrow(QueryException::class);

    expect(TenantContext::run($tenantA, fn () => $modelClass::query()->count()))->toBe(0);
})->with([
    'order with another tenant\'s patient' => [Order::class, Patient::class, 'patient_id'],
    'order item with another tenant\'s order' => [OrderItem::class, Order::class, 'order_id'],
    'order item with another tenant\'s sample' => [OrderItem::class, Sample::class, 'sample_id'],
    'sample with another tenant\'s order' => [Sample::class, Order::class, 'order_id'],
    'result with another tenant\'s order item' => [Result::class, OrderItem::class, 'order_item_id'],
    'result with another tenant\'s component' => [Result::class, LabTestComponent::class, 'lab_test_component_id'],
    'invoice with another tenant\'s order' => [Invoice::class, Order::class, 'order_id'],
    'payment with another tenant\'s invoice' => [Payment::class, Invoice::class, 'invoice_id'],
]);

test('platform admin access to tenant data is explicit through TenantContext::run', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $patientA = TenantContext::run($tenantA, fn () => Patient::factory()->create());
    $patientB = TenantContext::run($tenantB, fn () => Patient::factory()->create());

    $admin = User::factory()->platformAdmin()->create();

    expect($admin->isPlatformAdmin())->toBeTrue();
    expect(fn () => Patient::query()->get())->toThrow(TenantNotResolvedException::class);

    $visibleToA = TenantContext::run($tenantA->id, fn () => Patient::query()->pluck('id')->all());
    $visibleToB = TenantContext::run($tenantB->id, fn () => Patient::query()->pluck('id')->all());

    expect($visibleToA)->toBe([$patientA->id])
        ->and($visibleToB)->toBe([$patientB->id])
        ->and(app(TenantContext::class)->hasTenant())->toBeFalse();
});
