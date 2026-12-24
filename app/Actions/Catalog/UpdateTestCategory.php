<?php

namespace App\Actions\Catalog;

use App\Models\TestCategory;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

class UpdateTestCategory
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Update a test category in the active tenant and record the changes in the audit trail.
     *
     * @param  array{name?: string, sort_order?: int, is_active?: bool}  $attributes
     */
    public function handle(TestCategory $category, array $attributes): TestCategory
    {
        return TestCategoryNameConflict::guard(fn (): TestCategory => DB::transaction(function () use ($category, $attributes): TestCategory {
            $category->fill($attributes);
            $category->save();

            $this->auditLogger->logChanges('catalog.category.updated', $category, 'Test category updated.');

            return $category;
        }));
    }
}
