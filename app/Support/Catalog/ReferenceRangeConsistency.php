<?php

namespace App\Support\Catalog;

/**
 * Checks a component's normalized reference ranges for conflicting bounds and age bands (LMS-063).
 *
 * @phpstan-type RangeData array{
 *     gender: string,
 *     age_min_months: int|null,
 *     age_max_months: int|null,
 *     low: numeric-string|null,
 *     high: numeric-string|null,
 *     critical_low: numeric-string|null,
 *     critical_high: numeric-string|null,
 *     text_range: string|null,
 * }
 * @phpstan-type Violation array{
 *     type: 'low_not_less_than_high'|'critical_low_not_less_than_low'|'critical_high_not_greater_than_high'|'age_min_after_age_max',
 *     index: int,
 *     other: null,
 * }|array{
 *     type: 'duplicate'|'overlap',
 *     index: int,
 *     other: int,
 * }
 */
class ReferenceRangeConsistency
{
    /**
     * List every violation across a component's normalized ranges.
     *
     * Numeric bounds must satisfy critical_low < low < high < critical_high when
     * critical limits are set, and every age band must satisfy age_min_months <=
     * age_max_months. Ranges with the same gender may not have overlapping
     * (inclusive) age bands; different genders and the "any" fallback may overlap.
     *
     * @param  array<int, RangeData>  $ranges
     * @return array<int, Violation>
     */
    public function violations(array $ranges, bool $numeric): array
    {
        $violations = [];
        $previous = [];

        foreach ($ranges as $index => $range) {
            if ($numeric) {
                if ($range['low'] !== null
                    && $range['high'] !== null
                    && bccomp($range['low'], $range['high'], 4) >= 0) {
                    $violations[] = [
                        'type' => 'low_not_less_than_high',
                        'index' => $index,
                        'other' => null,
                    ];
                }

                if ($range['critical_low'] !== null
                    && $range['low'] !== null
                    && bccomp($range['critical_low'], $range['low'], 4) >= 0) {
                    $violations[] = [
                        'type' => 'critical_low_not_less_than_low',
                        'index' => $index,
                        'other' => null,
                    ];
                }

                if ($range['critical_high'] !== null
                    && $range['high'] !== null
                    && bccomp($range['critical_high'], $range['high'], 4) <= 0) {
                    $violations[] = [
                        'type' => 'critical_high_not_greater_than_high',
                        'index' => $index,
                        'other' => null,
                    ];
                }
            }

            if ($range['age_min_months'] !== null
                && $range['age_max_months'] !== null
                && $range['age_min_months'] > $range['age_max_months']) {
                $violations[] = [
                    'type' => 'age_min_after_age_max',
                    'index' => $index,
                    'other' => null,
                ];
            }

            $duplicateReported = false;

            foreach ($previous as $otherIndex => $other) {
                if ($other === $range) {
                    if (! $duplicateReported) {
                        $violations[] = [
                            'type' => 'duplicate',
                            'index' => $index,
                            'other' => $otherIndex,
                        ];

                        $duplicateReported = true;
                    }

                    continue;
                }

                if (! $this->sameGender($range, $other)
                    || ! $this->ageBandsOverlap($range, $other)) {
                    continue;
                }

                $violations[] = [
                    'type' => 'overlap',
                    'index' => $index,
                    'other' => $otherIndex,
                ];
            }

            $previous[$index] = $range;
        }

        return $violations;
    }

    /**
     * @param  RangeData  $first
     * @param  RangeData  $second
     */
    private function sameGender(array $first, array $second): bool
    {
        return mb_strtolower(trim($first['gender'])) === mb_strtolower(trim($second['gender']));
    }

    /**
     * Age bands use inclusive bounds, so touching endpoints overlap; null bounds are open-ended.
     *
     * @param  RangeData  $first
     * @param  RangeData  $second
     */
    private function ageBandsOverlap(array $first, array $second): bool
    {
        if ($first['age_max_months'] !== null
            && $second['age_min_months'] !== null
            && $second['age_min_months'] > $first['age_max_months']) {
            return false;
        }

        if ($second['age_max_months'] !== null
            && $first['age_min_months'] !== null
            && $first['age_min_months'] > $second['age_max_months']) {
            return false;
        }

        return true;
    }
}
