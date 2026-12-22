<?php

use App\Enums\DocumentType;
use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\TenantSequence;
use App\Support\Numbering\DocumentNumberGenerator;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * @return array<string, array{0: class-string<Model>, 1: string, 2: string, 3: Closure(): Model}>
 */
function documentNumberRecords(): array
{
    return [
        'patients' => [
            Patient::class,
            'patient_code',
            'PAT-000001',
            fn (): Patient => Patient::factory()->create(['patient_code' => 'PAT-000001']),
        ],
        'orders' => [
            Order::class,
            'order_number',
            'ORD-000001',
            fn (): Order => Order::factory()->create(['order_number' => 'ORD-000001']),
        ],
        'invoices' => [
            Invoice::class,
            'invoice_number',
            'INV-000001',
            fn (): Invoice => Invoice::factory()->create(['invoice_number' => 'INV-000001']),
        ],
    ];
}

test('generates the first formatted number for each document type', function (DocumentType $type, string $expected) {
    $tenant = Tenant::factory()->create();

    $number = TenantContext::run($tenant, fn (): string => app(DocumentNumberGenerator::class)->generate($type));

    expect($number)->toBe($expected);

    TenantContext::run($tenant, function () use ($tenant, $type): void {
        $sequence = TenantSequence::query()
            ->where('key', $type->value)
            ->sole();

        expect($sequence->tenant_id)->toBe($tenant->id)
            ->and($sequence->key)->toBe($type)
            ->and($sequence->next_number)->toBe(2);
    });
})->with([
    'patient' => [DocumentType::Patient, 'PAT-000001'],
    'order' => [DocumentType::Order, 'ORD-000001'],
    'invoice' => [DocumentType::Invoice, 'INV-000001'],
    'sample' => [DocumentType::Sample, 'SMP-000001'],
]);

test('increments each document type sequence independently', function () {
    $tenant = Tenant::factory()->create();
    $generator = app(DocumentNumberGenerator::class);

    $numbers = TenantContext::run($tenant, fn (): array => [
        $generator->generate(DocumentType::Patient),
        $generator->generate(DocumentType::Order),
        $generator->generate(DocumentType::Patient),
        $generator->generate(DocumentType::Order),
    ]);

    expect($numbers)->toBe([
        'PAT-000001',
        'ORD-000001',
        'PAT-000002',
        'ORD-000002',
    ]);
});

test('tenants have independent sequences', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $generator = app(DocumentNumberGenerator::class);

    $firstForA = TenantContext::run($tenantA, fn (): string => $generator->generate(DocumentType::Order));
    $firstForB = TenantContext::run($tenantB, fn (): string => $generator->generate(DocumentType::Order));
    $secondForA = TenantContext::run($tenantA, fn (): string => $generator->generate(DocumentType::Order));

    expect($firstForA)->toBe('ORD-000001')
        ->and($firstForB)->toBe('ORD-000001')
        ->and($secondForA)->toBe('ORD-000002');

    expect(TenantContext::run($tenantA, fn (): int => TenantSequence::query()
        ->where('key', DocumentType::Order->value)
        ->sole()
        ->next_number))->toBe(3);

    expect(TenantContext::run($tenantB, fn (): int => TenantSequence::query()
        ->where('key', DocumentType::Order->value)
        ->sole()
        ->next_number))->toBe(2);
});

test('tenant sequences have a unique key per tenant', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    TenantContext::run($tenantA, fn () => TenantSequence::factory()->create(['key' => DocumentType::Order->value]));

    expect(fn () => TenantContext::run($tenantA, fn () => TenantSequence::factory()->create(['key' => DocumentType::Order->value])))
        ->toThrow(QueryException::class);

    expect(TenantContext::run($tenantA, fn (): int => TenantSequence::query()
        ->where('key', DocumentType::Order->value)
        ->count()))->toBe(1);

    $otherTenantSequence = TenantContext::run($tenantB, fn () => TenantSequence::factory()->create([
        'key' => DocumentType::Order->value,
    ]));

    expect($otherTenantSequence->tenant_id)->toBe($tenantB->id)
        ->and($otherTenantSequence->key)->toBe(DocumentType::Order);
});

test('document numbers are unique per tenant and reusable across tenants', function (string $modelClass, string $column, string $number, Closure $createRecord) {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $recordForA = TenantContext::run($tenantA, $createRecord);
    $recordForB = TenantContext::run($tenantB, $createRecord);

    expect($recordForA->getAttribute($column))->toBe($number)
        ->and($recordForB->getAttribute($column))->toBe($number);

    expect(fn () => TenantContext::run($tenantA, $createRecord))
        ->toThrow(QueryException::class);

    expect(TenantContext::run($tenantA, fn (): int => $modelClass::query()->where($column, $number)->count()))
        ->toBe(1);

    expect(TenantContext::run($tenantB, fn (): int => $modelClass::query()->where($column, $number)->count()))
        ->toBe(1);
})->with(documentNumberRecords());

test('rolling back the surrounding transaction restores the sequence', function () {
    $tenant = Tenant::factory()->create();
    $generator = app(DocumentNumberGenerator::class);

    TenantContext::run($tenant, function () use ($generator): void {
        expect($generator->generate(DocumentType::Order))->toBe('ORD-000001');

        expect(fn () => DB::transaction(function () use ($generator): void {
            expect($generator->generate(DocumentType::Order))->toBe('ORD-000002');

            throw new RuntimeException('Order creation failed.');
        }))->toThrow(RuntimeException::class, 'Order creation failed.');

        expect($generator->generate(DocumentType::Order))->toBe('ORD-000002');

        expect(TenantSequence::query()
            ->where('key', DocumentType::Order->value)
            ->sole()
            ->next_number)->toBe(3);
    });
});

test('rolling back generation for a new sequence does not leave a sequence row', function () {
    $tenant = Tenant::factory()->create();
    $generator = app(DocumentNumberGenerator::class);

    TenantContext::run($tenant, function () use ($generator): void {
        expect(fn () => DB::transaction(function () use ($generator): void {
            expect($generator->generate(DocumentType::Sample))->toBe('SMP-000001');

            throw new RuntimeException('Sample creation failed.');
        }))->toThrow(RuntimeException::class, 'Sample creation failed.');

        expect(TenantSequence::query()->where('key', DocumentType::Sample->value)->exists())->toBeFalse();
        expect($generator->generate(DocumentType::Sample))->toBe('SMP-000001');
    });
});

test('generating a number requires an active tenant context', function () {
    expect(fn () => app(DocumentNumberGenerator::class)->generate(DocumentType::Patient))
        ->toThrow(TenantNotResolvedException::class);
});

test('an existing sequence is advanced by a single update without an insert attempt', function () {
    $tenant = Tenant::factory()->create();
    $generator = app(DocumentNumberGenerator::class);

    TenantContext::run($tenant, fn (): string => $generator->generate(DocumentType::Order));

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $number = TenantContext::run($tenant, fn (): string => $generator->generate(DocumentType::Order));
    } finally {
        DB::disableQueryLog();
    }

    $sequenceQueries = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $sql): bool => str_contains($sql, 'tenant_sequences'));

    expect($number)->toBe('ORD-000002')
        ->and($sequenceQueries->filter(fn (string $sql): bool => str_starts_with(strtolower($sql), 'insert')))->toBeEmpty()
        ->and($sequenceQueries->filter(fn (string $sql): bool => str_starts_with(strtolower($sql), 'update')))->toHaveCount(1);
});

test('creating sequences for a tenant prepares every document type without resetting existing ones', function () {
    $tenant = Tenant::factory()->create();
    $generator = app(DocumentNumberGenerator::class);

    TenantContext::run($tenant, fn (): string => $generator->generate(DocumentType::Order));

    $generator->createSequences($tenant);
    $generator->createSequences($tenant);

    expect(app(TenantContext::class)->hasTenant())->toBeFalse();

    TenantContext::run($tenant, function () use ($generator): void {
        expect(TenantSequence::query()->orderBy('key')->pluck('next_number', 'key')->all())->toBe([
            'INV' => 1,
            'ORD' => 2,
            'PAT' => 1,
            'SMP' => 1,
        ])
            ->and($generator->generate(DocumentType::Patient))->toBe('PAT-000001')
            ->and($generator->generate(DocumentType::Order))->toBe('ORD-000002');
    });
});
