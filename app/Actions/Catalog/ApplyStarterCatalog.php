<?php

namespace App\Actions\Catalog;

use App\Models\LabTest;
use App\Models\Tenant;
use App\Models\TestCategory;
use App\Support\Catalog\StarterCatalog;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

class ApplyStarterCatalog
{
    public function __construct(private readonly StarterCatalog $starterCatalog) {}

    /**
     * Seed any missing starter categories, tests, components and reference ranges.
     *
     * Existing tests are left untouched so local edits survive; each missing test code
     * is added back in its starter category. A category is only looked up or created
     * when one of its tests is missing, so renamed categories are not recreated.
     */
    public function handle(Tenant $tenant): void
    {
        TenantContext::run($tenant, function (): void {
            DB::transaction(function (): void {
                $existingCodes = LabTest::query()->pluck('code')->flip();

                foreach ($this->starterCatalog->categories() as $categoryIndex => $categoryData) {
                    $missingTests = array_filter(
                        $categoryData['tests'],
                        static fn (array $testData): bool => ! $existingCodes->has($testData['code']),
                    );

                    if ($missingTests === []) {
                        continue;
                    }

                    $category = TestCategory::query()->firstOrCreate(
                        ['name' => $categoryData['name']],
                        [
                            'sort_order' => $categoryIndex + 1,
                            'is_active' => true,
                        ],
                    );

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
            });
        });
    }
}
