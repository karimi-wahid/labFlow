<?php

use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Models\ReferenceRange;
use App\Models\Tenant;
use App\Models\TestCategory;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\StarterCatalogSeeder;

test('starter catalog seeder applies the catalog to every tenant', function () {
    $tenants = Tenant::factory()->count(2)->create();

    $this->seed(StarterCatalogSeeder::class);

    expect(app(TenantContext::class)->hasTenant())->toBeFalse();

    foreach ($tenants as $tenant) {
        TenantContext::run($tenant, function () use ($tenant): void {
            expect(TestCategory::query()->count())->toBe(7)
                ->and(LabTest::query()->count())->toBe(19)
                ->and(LabTestComponent::query()->count())->toBeGreaterThan(0)
                ->and(ReferenceRange::query()->count())->toBeGreaterThan(0)
                ->and(LabTest::query()->pluck('tenant_id')->unique()->values()->all())->toBe([$tenant->id])
                ->and(TestCategory::query()->pluck('tenant_id')->unique()->values()->all())->toBe([$tenant->id])
                ->and(LabTestComponent::query()->pluck('tenant_id')->unique()->values()->all())->toBe([$tenant->id])
                ->and(ReferenceRange::query()->pluck('tenant_id')->unique()->values()->all())->toBe([$tenant->id]);
        });
    }
});

test('starter catalog seeder is idempotent and restores missing tests without overwriting edits', function () {
    $tenant = Tenant::factory()->create();

    $this->seed(StarterCatalogSeeder::class);

    $initialCounts = TenantContext::run($tenant, fn (): array => [
        'categories' => TestCategory::query()->count(),
        'tests' => LabTest::query()->count(),
        'components' => LabTestComponent::query()->count(),
        'ranges' => ReferenceRange::query()->count(),
    ]);

    TenantContext::run($tenant, function (): void {
        LabTest::query()->where('code', 'CBC')->sole()->update([
            'name' => 'Custom CBC',
            'price_minor' => 77_000,
        ]);

        LabTest::query()->where('code', 'ESR')->sole()->delete();
    });

    $this->seed(StarterCatalogSeeder::class);

    TenantContext::run($tenant, function () use ($initialCounts): void {
        $cbc = LabTest::query()->where('code', 'CBC')->sole();

        expect(TestCategory::query()->count())->toBe($initialCounts['categories'])
            ->and(LabTest::query()->count())->toBe($initialCounts['tests'])
            ->and(LabTestComponent::query()->count())->toBe($initialCounts['components'])
            ->and(ReferenceRange::query()->count())->toBe($initialCounts['ranges'])
            ->and($cbc->name)->toBe('Custom CBC')
            ->and($cbc->price_minor)->toBe(77_000)
            ->and(LabTest::query()->where('code', 'ESR')->exists())->toBeTrue();
    });
});
