<?php

namespace App\Support\Catalog;

use App\Models\LabTestComponent;
use App\Models\ReferenceRange;

class LabTestComponentSnapshot
{
    /**
     * @return array{
     *     lab_test_id: int,
     *     name: string,
     *     unit: string|null,
     *     input_type: string,
     *     options: array<int, string>|null,
     *     normal_value: string|null,
     *     is_required: bool,
     *     sort_order: int,
     * }
     */
    public static function attributes(LabTestComponent $component): array
    {
        return [
            'lab_test_id' => $component->lab_test_id,
            'name' => $component->name,
            'unit' => $component->unit,
            'input_type' => $component->input_type->value,
            'options' => $component->options,
            'normal_value' => $component->normal_value,
            'is_required' => $component->is_required,
            'sort_order' => $component->sort_order,
        ];
    }

    /**
     * @return array{
     *     gender: string,
     *     age_min_months: int|null,
     *     age_max_months: int|null,
     *     low: string|null,
     *     high: string|null,
     *     critical_low: string|null,
     *     critical_high: string|null,
     *     text_range: string|null,
     * }
     */
    public static function range(ReferenceRange $range): array
    {
        return [
            'gender' => $range->gender,
            'age_min_months' => $range->age_min_months,
            'age_max_months' => $range->age_max_months,
            'low' => $range->low,
            'high' => $range->high,
            'critical_low' => $range->critical_low,
            'critical_high' => $range->critical_high,
            'text_range' => $range->text_range,
        ];
    }

    /**
     * @return array<int, array{
     *     gender: string,
     *     age_min_months: int|null,
     *     age_max_months: int|null,
     *     low: string|null,
     *     high: string|null,
     *     critical_low: string|null,
     *     critical_high: string|null,
     *     text_range: string|null,
     * }>
     */
    public static function ranges(LabTestComponent $component): array
    {
        return $component->referenceRanges()
            ->orderBy('id')
            ->get()
            ->map(static fn (ReferenceRange $range): array => self::range($range))
            ->values()
            ->all();
    }

    /**
     * @return array{
     *     lab_test_id: int,
     *     name: string,
     *     unit: string|null,
     *     input_type: string,
     *     options: array<int, string>|null,
     *     normal_value: string|null,
     *     is_required: bool,
     *     sort_order: int,
     *     reference_ranges: array<int, array{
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
    public static function full(LabTestComponent $component): array
    {
        return [
            ...self::attributes($component),
            'reference_ranges' => self::ranges($component),
        ];
    }
}
