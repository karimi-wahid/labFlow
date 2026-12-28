<?php

namespace App\Support\Catalog;

use App\Models\LabTestComponent;
use App\Models\Order;
use App\Models\ReferenceRange;

class ReferenceRangeResolver
{
    /**
     * Pick the most specific reference range that matches the patient's gender and age.
     *
     * Specificity order: gender and age, gender only, age only, then any patient.
     * Ranges with age bounds do not match when the patient's age is unknown, and
     * equally specific matches fall back to the earliest created range.
     */
    public function resolve(
        LabTestComponent $component,
        ?string $gender = null,
        ?int $ageMonths = null,
    ): ?ReferenceRange {
        $ranges = $component->relationLoaded('referenceRanges')
            ? $component->referenceRanges
            : $component->referenceRanges()->get();

        $normalizedGender = $gender === null ? null : mb_strtolower(trim($gender));

        if ($normalizedGender === '') {
            $normalizedGender = null;
        }

        return $ranges
            ->filter(function (ReferenceRange $range) use ($normalizedGender, $ageMonths): bool {
                $rangeGender = mb_strtolower(trim($range->gender));

                if ($rangeGender !== 'any' && $rangeGender !== $normalizedGender) {
                    return false;
                }

                return $this->matchesAge($range, $ageMonths);
            })
            ->sort(function (ReferenceRange $first, ReferenceRange $second): int {
                $specificity = $this->specificity($second) <=> $this->specificity($first);

                return $specificity !== 0 ? $specificity : ((int) $first->id <=> (int) $second->id);
            })
            ->first();
    }

    /**
     * Resolve a range from the age and gender captured when the order was created.
     *
     * The patient's current record is deliberately ignored, so editing the
     * patient later never changes the ranges on existing orders.
     */
    public function resolveForOrder(LabTestComponent $component, Order $order): ?ReferenceRange
    {
        return $this->resolve($component, $order->patient_gender, $order->patient_age_months);
    }

    private function matchesAge(ReferenceRange $range, ?int $ageMonths): bool
    {
        $hasAgeBand = $range->age_min_months !== null || $range->age_max_months !== null;

        if ($ageMonths === null) {
            return ! $hasAgeBand;
        }

        if ($range->age_min_months !== null && $ageMonths < $range->age_min_months) {
            return false;
        }

        if ($range->age_max_months !== null && $ageMonths > $range->age_max_months) {
            return false;
        }

        return true;
    }

    private function specificity(ReferenceRange $range): int
    {
        $hasGender = mb_strtolower(trim($range->gender)) !== 'any';
        $hasAge = $range->age_min_months !== null || $range->age_max_months !== null;

        return 1 + ($hasGender ? 2 : 0) + ($hasAge ? 1 : 0);
    }
}
