<?php

use App\Actions\Catalog\ApplyStarterCatalog;
use App\Enums\InputType;
use App\Enums\SampleType;
use App\Enums\UserRole;
use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Models\AuditLog;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Models\ReferenceRange;
use App\Models\Tenant;
use App\Models\TestCategory;
use App\Models\User;
use App\Support\Catalog\ReferenceRangeConsistency;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;

dataset('starter catalog actors', [
    'owner' => [UserRole::Owner, false],
    'manager' => [UserRole::Manager, false],
    'doctor with owner flag' => [UserRole::Doctor, true],
]);

dataset('users who cannot load the starter catalog', [
    'lab technician' => [UserRole::LabTechnician],
    'doctor' => [UserRole::Doctor],
    'receptionist' => [UserRole::Receptionist],
]);

function starterCatalogActor(UserRole $role, bool $isOwner = false): User
{
    return User::factory()->create([
        'role' => $role,
        'is_owner' => $isOwner,
    ]);
}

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
                    ->and($component->referenceRanges)->not->toBeEmpty()
                    ->and($component->referenceRanges->pluck('gender')->count())
                    ->toBe($component->referenceRanges->pluck('gender')->unique()->count());

                if ($component->input_type === InputType::Numeric) {
                    expect($component->unit)->toBeString()->not->toBeEmpty();
                }

                $ranges = $component->referenceRanges
                    ->map(fn (ReferenceRange $range): array => [
                        'gender' => $range->gender,
                        'age_min_months' => $range->age_min_months,
                        'age_max_months' => $range->age_max_months,
                        'low' => $range->low,
                        'high' => $range->high,
                        'critical_low' => $range->critical_low,
                        'critical_high' => $range->critical_high,
                        'text_range' => $range->text_range,
                    ])
                    ->all();

                expect((new ReferenceRangeConsistency)->violations(
                    $ranges,
                    $component->input_type === InputType::Numeric,
                ))->toBe([]);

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
                    $lowercaseOptions = array_map(mb_strtolower(...), $component->options ?? []);

                    expect($component->options)->toBeArray()->not->toBeEmpty()
                        ->and($component->normal_value)->not->toBeNull()
                        ->and($component->options)->toContain($component->normal_value)
                        ->and($lowercaseOptions)->toBe(array_values(array_unique($lowercaseOptions)));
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

test('applying the starter catalog returns added codes and audits them once', function () {
    $user = starterCatalogActor(UserRole::Owner);
    $tenant = $user->tenant;
    $apply = app(ApplyStarterCatalog::class);

    $addedCodes = $apply->handle($tenant, $user);

    TenantContext::run($tenant, function (): void {
        LabTest::query()->where('code', 'ESR')->sole()->delete();
    });

    $readdedCodes = $apply->handle($tenant, $user);
    $nothingAdded = $apply->handle($tenant, $user);

    $logs = TenantContext::run($tenant, fn () => AuditLog::query()->orderBy('id')->get());

    expect($addedCodes)->toHaveCount(19)
        ->and($addedCodes)->toContain('CBC', 'ESR', 'URINE_RE')
        ->and($readdedCodes)->toBe(['ESR'])
        ->and($nothingAdded)->toBe([])
        ->and($logs)->toHaveCount(2)
        ->and($logs->pluck('event')->unique()->all())->toBe(['catalog.starter_catalog.applied'])
        ->and($logs->pluck('user_id')->unique()->all())->toBe([$user->id])
        ->and($logs[0]->properties)->toBe(['added_codes' => $addedCodes])
        ->and($logs[1]->properties)->toBe(['added_codes' => ['ESR']]);
});

test('applying the starter catalog matches existing categories regardless of letter case', function () {
    $tenant = Tenant::factory()->create();
    $apply = app(ApplyStarterCatalog::class);

    $apply->handle($tenant);

    TenantContext::run($tenant, function (): void {
        TestCategory::query()->where('name', 'Hematology')->sole()->update(['name' => 'HEMATOLOGY']);
        LabTest::query()->where('code', 'ESR')->sole()->delete();
    });

    $apply->handle($tenant);

    TenantContext::run($tenant, function (): void {
        expect(TestCategory::query()->count())->toBe(7)
            ->and(LabTest::query()->where('code', 'ESR')->sole()->category->name)->toBe('HEMATOLOGY');
    });
});

test('owners and managers can load the starter catalog into an empty catalog', function (UserRole $role, bool $isOwner) {
    $user = starterCatalogActor($role, $isOwner);
    $tenant = $user->tenant;

    $this->actingAs($user)
        ->get(route('catalog.tests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('catalog/tests/index')
            ->where('has_tests', false)
            ->has('tests.data', 0)
        );

    $this->actingAs($user)
        ->post(route('catalog.tests.starter-catalog'))
        ->assertRedirect(route('catalog.tests.index'))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Added 19 tests from the starter catalog.',
        ]);

    TenantContext::run($tenant, function () use ($tenant, $user): void {
        expect(TestCategory::query()->count())->toBe(7)
            ->and(LabTest::query()->count())->toBe(19)
            ->and(LabTest::query()->distinct()->count('code'))->toBe(19)
            ->and(LabTest::query()->pluck('tenant_id')->unique()->values()->all())->toBe([$tenant->id])
            ->and(LabTestComponent::query()->count())->toBeGreaterThan(0)
            ->and(ReferenceRange::query()->count())->toBeGreaterThan(0)
            ->and(AuditLog::query()->sole()->user_id)->toBe($user->id);
    });

    $this->actingAs($user)
        ->get(route('catalog.tests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('has_tests', true)
            ->where('tests.total', 19)
        );
})->with('starter catalog actors');

test('the starter catalog action refuses a catalog that already has tests', function () {
    $user = starterCatalogActor(UserRole::Manager);
    $tenant = $user->tenant;

    TenantContext::run($tenant, function (): void {
        $category = TestCategory::factory()->create(['name' => 'Hematology']);

        LabTest::factory()->create([
            'test_category_id' => $category->id,
            'code' => 'CBC',
            'name' => 'Custom CBC',
            'is_active' => false,
        ]);
    });

    $this->actingAs($user)
        ->post(route('catalog.tests.starter-catalog'))
        ->assertRedirect(route('catalog.tests.index'))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'error',
            'message' => 'The starter catalog can only be loaded into an empty catalog.',
        ]);

    TenantContext::run($tenant, function (): void {
        expect(TestCategory::query()->count())->toBe(1)
            ->and(LabTest::query()->count())->toBe(1)
            ->and(LabTest::query()->sole()->name)->toBe('Custom CBC')
            ->and(AuditLog::query()->count())->toBe(0);
    });
});

test('users without lab settings permission cannot load the starter catalog', function (UserRole $role) {
    $user = starterCatalogActor($role);

    $this->actingAs($user)
        ->post(route('catalog.tests.starter-catalog'))
        ->assertForbidden();

    TenantContext::run($user->tenant, function (): void {
        expect(LabTest::query()->count())->toBe(0)
            ->and(TestCategory::query()->count())->toBe(0);
    });
})->with('users who cannot load the starter catalog');

test('starter catalog action only seeds the acting users tenant', function () {
    $user = starterCatalogActor(UserRole::Manager);
    $otherTenant = Tenant::factory()->create();

    $this->actingAs($user)
        ->post(route('catalog.tests.starter-catalog'))
        ->assertRedirect(route('catalog.tests.index'));

    TenantContext::run($otherTenant, function (): void {
        expect(TestCategory::query()->count())->toBe(0)
            ->and(LabTest::query()->count())->toBe(0);
    });

    TenantContext::run($user->tenant, function (): void {
        expect(LabTest::query()->count())->toBe(19);
    });
});
