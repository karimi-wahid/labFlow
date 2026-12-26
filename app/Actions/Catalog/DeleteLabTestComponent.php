<?php

namespace App\Actions\Catalog;

use App\Exceptions\Domain\LabTestComponentHasResultsException;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Support\Audit\AuditLogger;
use App\Support\Catalog\LabTestComponentSnapshot;
use Illuminate\Support\Facades\DB;

class DeleteLabTestComponent
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Delete a catalog test component that has no recorded results.
     *
     * The component row is locked while checking for results so a concurrent
     * result cannot be recorded before deletion. The audit entry is written
     * first, while the component and its ranges still exist, and rolls back
     * with the delete.
     *
     * @throws LabTestComponentHasResultsException
     */
    public function handle(LabTestComponent $component): void
    {
        DB::transaction(function () use ($component): void {
            LabTest::query()
                ->lockForUpdate()
                ->findOrFail($component->lab_test_id);

            $lockedComponent = LabTestComponent::query()
                ->where('lab_test_id', $component->lab_test_id)
                ->lockForUpdate()
                ->findOrFail($component->id);

            if ($lockedComponent->results()->exists()) {
                throw LabTestComponentHasResultsException::forComponent($lockedComponent);
            }

            $this->auditLogger->log(
                'catalog.test_component.deleted',
                $lockedComponent,
                'Test component deleted.',
                LabTestComponentSnapshot::full($lockedComponent),
            );

            $lockedComponent->delete();
        });
    }
}
