<?php

namespace App\Actions\Catalog;

use App\Models\TestCategory;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

class CreateTestCategory
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Create a test category in the active tenant and record it in the audit trail.
     *
     * @param  array{name: string, sort_order?: int, is_active?: bool}  $attributes
     */
    public function handle(array $attributes): TestCategory
    {
        return TestCategoryNameConflict::guard(fn (): TestCategory => DB::transaction(function () use ($attributes): TestCategory {
            $category = TestCategory::query()->create([
                'name' => $attributes['name'],
                'sort_order' => $attributes['sort_order'] ?? 0,
                'is_active' => $attributes['is_active'] ?? true,
            ]);

            $this->auditLogger->log(
                'catalog.category.created',
                $category,
                'Test category created.',
                $category->only(['name', 'sort_order', 'is_active']),
            );

            return $category;
        }));
    }
}
