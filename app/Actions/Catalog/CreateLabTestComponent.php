<?php

namespace App\Actions\Catalog;

use App\Enums\InputType;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Support\Audit\AuditLogger;
use App\Support\Catalog\LabTestComponentSnapshot;
use Illuminate\Support\Facades\DB;

class CreateLabTestComponent
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Create a component on a catalog test with its reference ranges.
     *
     * @param  array{
     *     name: string,
     *     unit?: string|null,
     *     input_type: InputType,
     *     options?: array<int, string>|null,
     *     normal_value?: string|null,
     *     is_required?: bool,
     *     sort_order?: int,
     *     reference_ranges?: array<int, array{
     *         gender: string,
     *         age_min_months: int|null,
     *         age_max_months: int|null,
     *         low: string|null,
     *         high: string|null,
     *         critical_low: string|null,
     *         critical_high: string|null,
     *         text_range: string|null,
     *     }>,
     * }  $attributes
     */
    public function handle(LabTest $labTest, array $attributes): LabTestComponent
    {
        return DB::transaction(function () use ($labTest, $attributes): LabTestComponent {
            $lockedTest = LabTest::query()
                ->lockForUpdate()
                ->findOrFail($labTest->id);

            $component = $lockedTest->components()->create([
                'name' => $attributes['name'],
                'unit' => $attributes['unit'] ?? null,
                'input_type' => $attributes['input_type'],
                'options' => $attributes['options'] ?? null,
                'normal_value' => $attributes['normal_value'] ?? null,
                'is_required' => $attributes['is_required'] ?? true,
                'sort_order' => $attributes['sort_order'] ?? 0,
            ]);

            $component->referenceRanges()->createMany($attributes['reference_ranges'] ?? []);

            $this->auditLogger->log(
                'catalog.test_component.created',
                $component,
                'Test component created.',
                LabTestComponentSnapshot::full($component),
            );

            return $component;
        });
    }
}
