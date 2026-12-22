<?php

use App\Actions\Catalog\ApplyStarterCatalog;
use App\Enums\InputType;
use App\Enums\SampleType;
use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Models\ReferenceRange;
use App\Models\Tenant;
use App\Models\TestCategory;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\QueryException;

test('starter catalog seeds common tests with components and reference ranges', function () {
    $tenant = Tenant::factory()->create();

    app(ApplyStarterCatalog::class)->handle($tenant);

    TenantContext::run($tenant, function () use ($tenant): void {
        $tests = LabTest::query()
            ->with('category', 'components.referenceRanges')
            ->get();

        $expectedCodes = [
            'CBC', 'ESR', 'FBS', 'RBS', 'HBA1C', 'LIPID', 'LFT', 'RFT',
            'ELECTROLYTES', 'THYROID', 'CRP', 'ASO', 'RA', 'HBSAG', 'HCV',
            'HIV', 'URINE_RE', 'STOOL_RE', 'URINE_CULTURE',
        ];

        expect(TestCategory::query()->count())->toBe(7)
            ->and($tests)->toHaveCount(19)
            ->and(array_values(array_diff($expectedCodes, $tests->pluck('code')->all())))->toBe([]);

        foreach ($tests as $test) {
            expect($test->tenant_id)->toBe($tenant->id)
                ->and($test->code)->toBe(strtoupper($test->code))
                ->and($test->sample_type)->toBeInstanceOf(SampleType::class)
                ->and($test->category->tenant_id)->toBe($tenant->id)
                ->and($test->components)->not->toBeEmpty();

            foreach ($test->components as $component) {
                expect($component->tenant_id)->toBe($tenant->id)
                    ->and($component->input_type)->toBeInstanceOf(InputType::class)
                    ->and($component->referenceRanges)->not->toBeEmpty();

                foreach ($component->referenceRanges as $range) {
                    expect($range->tenant_id)->toBe($tenant->id)
                        ->and($range->gender)->not->toBeEmpty();

                    if ($component->input_type === InputType::Numeric) {
                        expect($range->low)->not->toBeNull()
                            ->and($range->high)->not->toBeNull()
                            ->and((float) $range->low)->toBeLessThan((float) $range->high);

                        if ($range->critical_low !== null) {
                            expect((float) $range->critical_low)->toBeLessThan((float) $range->low);
                        }

                        if ($range->critical_high !== null) {
                            expect((float) $range->high)->toBeLessThan((float) $range->critical_high);
                        }
                    } else {
                        expect($range->text_range)->not->toBeNull();
                    }
                }

                if ($component->input_type === InputType::Select) {
                    expect($component->options)->toBeArray()->not->toBeEmpty()
                        ->and($component->normal_value)->not->toBeNull();
                }

                if ($component->input_type === InputType::Text) {
                    expect($component->normal_value)->not->toBeNull();
                }
            }
        }
    });
});

test('applying the starter catalog again restores deleted tests without duplicates or overwriting edits', function () {
    $tenant = Tenant::factory()->create();
    $apply = app(ApplyStarterCatalog::class);

    $apply->handle($tenant);

    $initialCounts = TenantContext::run($tenant, fn (): array => [
        'tests' => LabTest::query()->count(),
        'components' => LabTestComponent::query()->count(),
        'ranges' => ReferenceRange::query()->count(),
    ]);

    TenantContext::run($tenant, function (): void {
        LabTest::query()->where('code', 'CBC')->sole()->update([
            'name' => 'Custom CBC',
            'price_minor' => 99_000,
        ]);

        LabTest::query()->where('code', 'ESR')->sole()->delete();
    });

    $apply->handle($tenant);

    TenantContext::run($tenant, function () use ($initialCounts): void {
        $cbc = LabTest::query()->where('code', 'CBC')->sole();

        expect(LabTest::query()->count())->toBe($initialCounts['tests'])
            ->and(LabTest::query()->distinct()->count('code'))->toBe($initialCounts['tests'])
            ->and(LabTest::query()->where('code', 'ESR')->exists())->toBeTrue()
            ->and($cbc->name)->toBe('Custom CBC')
            ->and($cbc->price_minor)->toBe(99_000)
            ->and(LabTestComponent::query()->count())->toBe($initialCounts['components'])
            ->and(ReferenceRange::query()->count())->toBe($initialCounts['ranges']);
    });
});

test('applying the starter catalog again does not recreate a renamed category', function () {
    $tenant = Tenant::factory()->create();
    $apply = app(ApplyStarterCatalog::class);

    $apply->handle($tenant);

    TenantContext::run($tenant, function (): void {
        TestCategory::query()->where('name', 'Hematology')->sole()->update(['name' => 'Haematology']);
    });

    $apply->handle($tenant);

    TenantContext::run($tenant, function (): void {
        expect(TestCategory::query()->count())->toBe(7)
            ->and(TestCategory::query()->where('name', 'Hematology')->exists())->toBeFalse()
            ->and(LabTest::query()->where('code', 'CBC')->sole()->category->name)->toBe('Haematology');
    });
});

test('starter catalog records are isolated per tenant and require tenant context', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $apply = app(ApplyStarterCatalog::class);

    $apply->handle($tenantA);

    expect(app(TenantContext::class)->hasTenant())->toBeFalse();

    TenantContext::run($tenantB, function () use ($apply, $tenantA, $tenantB): void {
        expect(TestCategory::query()->count())->toBe(0)
            ->and(LabTest::query()->count())->toBe(0)
            ->and(LabTestComponent::query()->count())->toBe(0)
            ->and(ReferenceRange::query()->count())->toBe(0);

        $apply->handle($tenantA);

        expect(app(TenantContext::class)->tenantId())->toBe($tenantB->id);
    });

    expect(app(TenantContext::class)->hasTenant())->toBeFalse();

    expect(fn () => TestCategory::query()->count())->toThrow(TenantNotResolvedException::class);
    expect(fn () => LabTest::query()->count())->toThrow(TenantNotResolvedException::class);
    expect(fn () => LabTestComponent::query()->count())->toThrow(TenantNotResolvedException::class);
    expect(fn () => ReferenceRange::query()->count())->toThrow(TenantNotResolvedException::class);

    TenantContext::run($tenantA, function (): void {
        expect(TestCategory::query()->count())->toBe(7)
            ->and(LabTest::query()->count())->toBe(19);
    });
});

test('catalog records cannot reference a parent owned by another tenant', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $categoryB = TenantContext::run($tenantB, fn () => TestCategory::factory()->create());
    $testB = TenantContext::run($tenantB, fn () => LabTest::factory()->create([
        'test_category_id' => $categoryB->id,
    ]));
    $componentB = TenantContext::run($tenantB, fn () => LabTestComponent::factory()->create([
        'lab_test_id' => $testB->id,
    ]));

    TenantContext::run($tenantA, function () use ($categoryB, $testB, $componentB): void {
        expect(fn () => LabTest::factory()->create(['test_category_id' => $categoryB->id]))
            ->toThrow(QueryException::class);
        expect(fn () => LabTestComponent::factory()->create(['lab_test_id' => $testB->id]))
            ->toThrow(QueryException::class);
        expect(fn () => ReferenceRange::factory()->create(['lab_test_component_id' => $componentB->id]))
            ->toThrow(QueryException::class);
    });

    TenantContext::run($tenantA, function (): void {
        expect(TestCategory::query()->count())->toBe(0)
            ->and(LabTest::query()->count())->toBe(0)
            ->and(LabTestComponent::query()->count())->toBe(0)
            ->and(ReferenceRange::query()->count())->toBe(0);
    });
});
