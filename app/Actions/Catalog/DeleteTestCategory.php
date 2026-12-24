<?php

namespace App\Actions\Catalog;

use App\Exceptions\Domain\TestCategoryHasTestsException;
use App\Models\TestCategory;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

class DeleteTestCategory
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Delete a test category that no longer has any tests.
     *
     * The category row is locked while checking for tests so a concurrent test
     * assignment cannot slip in before deletion. The audit entry is written
     * first, while the category still exists, and rolls back with the delete.
     *
     * @throws TestCategoryHasTestsException
     */
    public function handle(TestCategory $category): void
    {
        DB::transaction(function () use ($category): void {
            $lockedCategory = TestCategory::query()
                ->lockForUpdate()
                ->findOrFail($category->id);

            if ($lockedCategory->labTests()->exists()) {
                throw TestCategoryHasTestsException::forCategory($lockedCategory);
            }

            $this->auditLogger->log(
                'catalog.category.deleted',
                $lockedCategory,
                'Test category deleted.',
                $lockedCategory->only(['name', 'sort_order', 'is_active']),
            );

            $lockedCategory->delete();
        });
    }
}
