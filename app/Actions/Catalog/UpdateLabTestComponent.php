<?php

namespace App\Actions\Catalog;

use App\Enums\InputType;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Support\Audit\AuditLogger;
use App\Support\Catalog\LabTestComponentSnapshot;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateLabTestComponent
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Update a catalog test component and audit changed attributes and ranges.
     *
     * When reference_ranges is omitted the existing ranges are kept. When it is
     * present the ranges are replaced with the validated rows. Once results are
     * recorded the input type and unit are fixed, because past results are read
     * through them; the check runs under the row lock.
     *
     * @param  array{
     *     name?: string,
     *     unit?: string|null,
     *     input_type?: InputType,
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
     *
     * @throws ValidationException
     */
    public function handle(LabTestComponent $component, array $attributes): LabTestComponent
    {
        return DB::transaction(function () use ($component, $attributes): LabTestComponent {
            LabTest::query()
                ->lockForUpdate()
                ->findOrFail($component->lab_test_id);

            $lockedComponent = LabTestComponent::query()
                ->where('lab_test_id', $component->lab_test_id)
                ->lockForUpdate()
                ->findOrFail($component->id);

            $this->ensureResultDefinitionUnchanged($lockedComponent, $attributes);

            $oldAttributes = LabTestComponentSnapshot::attributes($lockedComponent);

            $lockedComponent->fill(Arr::except($attributes, ['reference_ranges']));
            $lockedComponent->save();

            $rangeChanges = array_key_exists('reference_ranges', $attributes);
            $oldRanges = [];
            $newRanges = [];

            if ($rangeChanges) {
                $oldRanges = LabTestComponentSnapshot::ranges($lockedComponent);

                $lockedComponent->referenceRanges()->delete();
                $lockedComponent->referenceRanges()->createMany($attributes['reference_ranges']);

                $newRanges = LabTestComponentSnapshot::ranges($lockedComponent);
            }

            $newAttributes = LabTestComponentSnapshot::attributes($lockedComponent);
            $oldChanges = [];
            $newChanges = [];

            foreach ($newAttributes as $key => $value) {
                if ($oldAttributes[$key] !== $value) {
                    $oldChanges[$key] = $oldAttributes[$key];
                    $newChanges[$key] = $value;
                }
            }

            if ($rangeChanges && $oldRanges !== $newRanges) {
                $oldChanges['reference_ranges'] = $oldRanges;
                $newChanges['reference_ranges'] = $newRanges;
            }

            if ($newChanges !== []) {
                $this->auditLogger->log(
                    'catalog.test_component.updated',
                    $lockedComponent,
                    'Test component updated.',
                    [
                        'old' => $oldChanges,
                        'new' => $newChanges,
                    ],
                );
            }

            return $lockedComponent;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException
     */
    private function ensureResultDefinitionUnchanged(LabTestComponent $component, array $attributes): void
    {
        $messages = [];

        if (array_key_exists('input_type', $attributes) && $attributes['input_type'] !== $component->input_type) {
            $messages['input_type'] = __('The input type cannot be changed because this component already has recorded results.');
        }

        if (array_key_exists('unit', $attributes) && $attributes['unit'] !== $component->unit) {
            $messages['unit'] = __('The unit cannot be changed because this component already has recorded results.');
        }

        if ($messages !== [] && $component->results()->exists()) {
            throw ValidationException::withMessages($messages);
        }
    }
}
