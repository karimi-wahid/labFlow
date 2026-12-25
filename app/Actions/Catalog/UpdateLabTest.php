<?php

namespace App\Actions\Catalog;

use App\Enums\SampleType;
use App\Models\LabTest;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

class UpdateLabTest
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Update a catalog test in the active tenant and record changed values.
     *
     * Price changes are included in the audit entry as old and new minor-unit
     * amounts, alongside any other changed attributes.
     *
     * @param  array{
     *     code?: string,
     *     name?: string,
     *     test_category_id?: int,
     *     sample_type?: SampleType,
     *     price_minor?: int,
     *     method?: string|null,
     *     turnaround_hours?: int|null,
     *     is_active?: bool,
     *     sort_order?: int,
     * }  $attributes
     */
    public function handle(LabTest $labTest, array $attributes): LabTest
    {
        return $this->apply($labTest, $attributes, 'catalog.test.updated', 'Lab test updated.');
    }

    /**
     * Hide a catalog test from new orders, keeping it on historical ones.
     */
    public function deactivate(LabTest $labTest): LabTest
    {
        return $this->apply($labTest, ['is_active' => false], 'catalog.test.deactivated', 'Lab test deactivated.');
    }

    /**
     * Make a catalog test available to new orders again.
     */
    public function activate(LabTest $labTest): LabTest
    {
        return $this->apply($labTest, ['is_active' => true], 'catalog.test.activated', 'Lab test activated.');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function apply(LabTest $labTest, array $attributes, string $event, string $description): LabTest
    {
        return LabTestCodeConflict::guard(fn (): LabTest => DB::transaction(function () use ($labTest, $attributes, $event, $description): LabTest {
            $lockedTest = LabTest::query()
                ->lockForUpdate()
                ->findOrFail($labTest->id);

            $lockedTest->fill($attributes);
            $lockedTest->save();

            $this->auditLogger->logChanges($event, $lockedTest, $description);

            return $lockedTest;
        }));
    }
}
