<?php

namespace App\Support\Catalog;

use App\Models\LabTest;
use App\Support\Billing\Money;

class LabTestPayload
{
    /**
     * The catalog test as the catalog pages receive it.
     *
     * @return array{
     *     id: int,
     *     code: string,
     *     name: string,
     *     test_category_id: int,
     *     category_name: string|null,
     *     sample_type: string,
     *     sample_type_label: string,
     *     method: string|null,
     *     price_minor: int,
     *     price: string,
     *     price_formatted: string,
     *     turnaround_hours: int|null,
     *     is_active: bool,
     *     sort_order: int,
     * }
     */
    public static function from(LabTest $labTest): array
    {
        return [
            'id' => $labTest->id,
            'code' => $labTest->code,
            'name' => $labTest->name,
            'test_category_id' => $labTest->test_category_id,
            'category_name' => $labTest->category?->name,
            'sample_type' => $labTest->sample_type->value,
            'sample_type_label' => $labTest->sample_type->label(),
            'method' => $labTest->method,
            'price_minor' => $labTest->price_minor,
            'price' => Money::toMajorString($labTest->price_minor),
            'price_formatted' => Money::format($labTest->price_minor),
            'turnaround_hours' => $labTest->turnaround_hours,
            'is_active' => $labTest->is_active,
            'sort_order' => $labTest->sort_order,
        ];
    }
}
