<?php

namespace App\Http\Controllers\Catalog;

use App\Actions\Catalog\CreateLabTestComponent;
use App\Actions\Catalog\DeleteLabTestComponent;
use App\Actions\Catalog\UpdateLabTestComponent;
use App\Enums\InputType;
use App\Exceptions\Domain\LabTestComponentHasResultsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\StoreLabTestComponentRequest;
use App\Http\Requests\Catalog\UpdateLabTestComponentRequest;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Models\ReferenceRange;
use App\Support\Catalog\LabTestPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LabTestComponentController extends Controller
{
    /**
     * List the given test's components with range and result counts.
     */
    public function index(LabTest $test): Response
    {
        Gate::authorize('view', $test);

        $test->loadMissing('category');

        $components = $test->components()
            ->with('referenceRanges')
            ->withCount('results')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (LabTestComponent $component): array => [
                ...$this->componentPayload($component),
                'results_count' => (int) $component->getAttribute('results_count'),
            ])
            ->values()
            ->all();

        return Inertia::render('catalog/tests/components/index', [
            'test' => LabTestPayload::from($test),
            'components' => $components,
        ]);
    }

    /**
     * Show the form for creating a component on the given test.
     */
    public function create(LabTest $test): Response
    {
        Gate::authorize('update', $test);

        $test->loadMissing('category');

        return Inertia::render('catalog/tests/components/create', [
            'test' => LabTestPayload::from($test),
            'input_types' => $this->inputTypeOptions(),
            'genders' => $this->genderOptions(),
        ]);
    }

    /**
     * Store a newly created component on the given test.
     */
    public function store(
        StoreLabTestComponentRequest $request,
        LabTest $test,
        CreateLabTestComponent $createLabTestComponent,
    ): RedirectResponse {
        Gate::authorize('update', $test);

        $createLabTestComponent->handle($test, $request->componentAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Component created.')]);

        return to_route('catalog.tests.components.index', ['test' => $test]);
    }

    /**
     * Show the form for editing the given test component.
     */
    public function edit(LabTest $test, LabTestComponent $component): Response
    {
        Gate::authorize('update', $test);

        $test->loadMissing('category');

        return Inertia::render('catalog/tests/components/edit', [
            'test' => LabTestPayload::from($test),
            'component' => $this->componentPayload($component),
            'input_types' => $this->inputTypeOptions(),
            'genders' => $this->genderOptions(),
            'has_results' => $component->results()->exists(),
        ]);
    }

    /**
     * Update the given test component.
     */
    public function update(
        UpdateLabTestComponentRequest $request,
        LabTest $test,
        LabTestComponent $component,
        UpdateLabTestComponent $updateLabTestComponent,
    ): RedirectResponse {
        Gate::authorize('update', $test);

        $updateLabTestComponent->handle($component, $request->componentAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Component updated.')]);

        return to_route('catalog.tests.components.index', ['test' => $test]);
    }

    /**
     * Delete the given test component when it has no recorded results.
     */
    public function destroy(
        LabTest $test,
        LabTestComponent $component,
        DeleteLabTestComponent $deleteLabTestComponent,
    ): RedirectResponse {
        Gate::authorize('update', $test);

        try {
            $deleteLabTestComponent->handle($component);
        } catch (LabTestComponentHasResultsException $exception) {
            return to_route('catalog.tests.components.index', ['test' => $test])
                ->withErrors(['component' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Component deleted.')]);

        return to_route('catalog.tests.components.index', ['test' => $test]);
    }

    /**
     * @return array{
     *     id: int,
     *     lab_test_id: int,
     *     name: string,
     *     unit: string|null,
     *     input_type: string,
     *     input_type_label: string,
     *     options: array<int, string>|null,
     *     normal_value: string|null,
     *     is_required: bool,
     *     sort_order: int,
     *     reference_ranges: array<int, array{
     *         id: int,
     *         gender: string,
     *         age_min_months: int|null,
     *         age_max_months: int|null,
     *         low: string|null,
     *         high: string|null,
     *         critical_low: string|null,
     *         critical_high: string|null,
     *         text_range: string|null,
     *     }>,
     * }
     */
    private function componentPayload(LabTestComponent $component): array
    {
        $ranges = $component->relationLoaded('referenceRanges')
            ? $component->referenceRanges->sortBy('id')->values()
            : $component->referenceRanges()->orderBy('id')->get();

        return [
            'id' => $component->id,
            'lab_test_id' => $component->lab_test_id,
            'name' => $component->name,
            'unit' => $component->unit,
            'input_type' => $component->input_type->value,
            'input_type_label' => $component->input_type->label(),
            'options' => $component->options,
            'normal_value' => $component->normal_value,
            'is_required' => $component->is_required,
            'sort_order' => $component->sort_order,
            'reference_ranges' => $ranges
                ->map(fn (ReferenceRange $range): array => [
                    'id' => $range->id,
                    'gender' => $range->gender,
                    'age_min_months' => $range->age_min_months,
                    'age_max_months' => $range->age_max_months,
                    'low' => $range->low,
                    'high' => $range->high,
                    'critical_low' => $range->critical_low,
                    'critical_high' => $range->critical_high,
                    'text_range' => $range->text_range,
                ])
                ->all(),
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function inputTypeOptions(): array
    {
        return array_map(
            static fn (InputType $inputType): array => [
                'value' => $inputType->value,
                'label' => $inputType->label(),
            ],
            InputType::cases(),
        );
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function genderOptions(): array
    {
        $labels = [
            'any' => __('Any'),
            'male' => __('Male'),
            'female' => __('Female'),
        ];

        return array_map(
            static fn (string $gender): array => [
                'value' => $gender,
                'label' => $labels[$gender],
            ],
            ReferenceRange::GENDERS,
        );
    }
}
