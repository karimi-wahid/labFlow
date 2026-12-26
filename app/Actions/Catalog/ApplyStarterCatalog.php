<?php

namespace App\Actions\Catalog;

use App\Models\LabTest;
use App\Models\Tenant;
use App\Models\TestCategory;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Catalog\StarterCatalog;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

class ApplyStarterCatalog
{
    public function __construct(
        private readonly StarterCatalog $starterCatalog,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Seed any missing starter categories, tests, components and reference ranges.
     *
     * Existing tests are left untouched so local edits survive; each missing test code
     * is added back in its starter category. A category is only looked up or created
     * when one of its tests is missing, so renamed categories are not recreated, and
     * it is matched regardless of letter case like the category form.
     *
     * The tenant row is locked first, so concurrent runs wait for each other and the
     * later one adds nothing. When tests are added, one audit entry lists their codes.
     *
     * @return array<int, string> The codes of the tests that were added.
     */
    public function handle(Tenant $tenant, ?User $actor = null): array
    {
        return TenantContext::run($tenant, function () use ($tenant, $actor): array {
            return DB::transaction(function () use ($tenant, $actor): array {
                Tenant::query()->lockForUpdate()->findOrFail($tenant->id);

                $existingCodes = LabTest::query()->pluck('code')->flip();
                $addedCodes = [];

                foreach ($this->starterCatalog->categories() as $categoryIndex => $categoryData) {
                    $missingTests = array_filter(
                        $categoryData['tests'],
                        static fn (array $testData): bool => ! $existingCodes->has($testData['code']),
                    );

                    if ($missingTests === []) {
                        continue;
                    }

                    $category = TestCategory::query()
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($categoryData['name'])])
                        ->first()
                        ?? TestCategory::query()->create([
                            'name' => $categoryData['name'],
                            'sort_order' => $categoryIndex + 1,
                            'is_active' => true,
                        ]);

                    foreach ($missingTests as $testIndex => $testData) {
                        $labTest = LabTest::query()->create([
                            'test_category_id' => $category->id,
                            'code' => $testData['code'],
                            'name' => $testData['name'],
                            'sample_type' => $testData['sample_type'],
                            'method' => $testData['method'] ?? null,
                            'price_minor' => $testData['price_minor'],
                            'turnaround_hours' => $testData['turnaround_hours'] ?? null,
                            'is_active' => true,
                            'sort_order' => $testIndex + 1,
                        ]);

                        $existingCodes->put($testData['code'], $testIndex);
                        $addedCodes[] = $labTest->code;

                        foreach ($testData['components'] as $componentIndex => $componentData) {
                            $component = $labTest->components()->create([
                                'name' => $componentData['name'],
                                'unit' => $componentData['unit'] ?? null,
                                'input_type' => $componentData['input_type'],
                                'options' => $componentData['options'] ?? null,
                                'normal_value' => $componentData['normal_value'] ?? null,
                                'is_required' => $componentData['is_required'] ?? true,
                                'sort_order' => $componentIndex + 1,
                            ]);

                            foreach ($componentData['ranges'] ?? [] as $rangeData) {
                                $component->referenceRanges()->create([
                                    'gender' => $rangeData['gender'],
                                    'low' => $rangeData['low'] ?? null,
                                    'high' => $rangeData['high'] ?? null,
                                    'critical_low' => $rangeData['critical_low'] ?? null,
                                    'critical_high' => $rangeData['critical_high'] ?? null,
                                    'text_range' => $rangeData['text_range'] ?? null,
                                ]);
                            }
                        }
                    }
                }

                if ($addedCodes !== []) {
                    $this->auditLogger->log(
                        'catalog.starter_catalog.applied',
                        null,
                        'Starter catalog applied.',
                        ['added_codes' => $addedCodes],
                        $actor,
                    );
                }

                return $addedCodes;
            });
        });
    }
}
