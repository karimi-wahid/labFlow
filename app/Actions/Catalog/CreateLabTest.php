<?php

namespace App\Actions\Catalog;

use App\Enums\SampleType;
use App\Models\LabTest;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

class CreateLabTest
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Create a catalog test in the active tenant and record it in the audit trail.
     *
     * @param  array{
     *     code: string,
     *     name: string,
     *     test_category_id: int,
     *     sample_type: SampleType,
     *     price_minor: int,
     *     method?: string|null,
     *     turnaround_hours?: int|null,
     *     is_active?: bool,
     *     sort_order?: int,
     * }  $attributes
     */
    public function handle(array $attributes): LabTest
    {
        return LabTestCodeConflict::guard(fn (): LabTest => DB::transaction(function () use ($attributes): LabTest {
            $labTest = LabTest::query()->create([
                'test_category_id' => $attributes['test_category_id'],
                'code' => mb_strtoupper($attributes['code']),
                'name' => $attributes['name'],
                'sample_type' => $attributes['sample_type'],
                'method' => $attributes['method'] ?? null,
                'price_minor' => $attributes['price_minor'],
                'turnaround_hours' => $attributes['turnaround_hours'] ?? null,
                'is_active' => $attributes['is_active'] ?? true,
                'sort_order' => $attributes['sort_order'] ?? 0,
            ]);

            $this->auditLogger->log(
                'catalog.test.created',
                $labTest,
                'Lab test created.',
                [
                    'test_category_id' => $labTest->test_category_id,
                    'code' => $labTest->code,
                    'name' => $labTest->name,
                    'sample_type' => $labTest->sample_type->value,
                    'method' => $labTest->method,
                    'price_minor' => $labTest->price_minor,
                    'turnaround_hours' => $labTest->turnaround_hours,
                    'is_active' => $labTest->is_active,
                    'sort_order' => $labTest->sort_order,
                ],
            );

            return $labTest;
        }));
    }
}
