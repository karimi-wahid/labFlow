<?php

use App\Support\Catalog\ReferenceRangeConsistency;

/**
 * @param  array<string, mixed>  $overrides
 * @return array{
 *     gender: string,
 *     age_min_months: int|null,
 *     age_max_months: int|null,
 *     low: numeric-string|null,
 *     high: numeric-string|null,
 *     critical_low: numeric-string|null,
 *     critical_high: numeric-string|null,
 *     text_range: string|null,
 * }
 */
function referenceRangeConsistencyRange(array $overrides = []): array
{
    return [
        'gender' => 'any',
        'age_min_months' => null,
        'age_max_months' => null,
        'low' => '12',
        'high' => '17.5',
        'critical_low' => null,
        'critical_high' => null,
        'text_range' => null,
        ...$overrides,
    ];
}

/**
 * @param  array<int, array<string, mixed>>  $ranges
 * @return array<int, array{type: string, index: int, other: int|null}>
 */
function referenceRangeConsistencyViolations(array $ranges, bool $numeric = true): array
{
    return (new ReferenceRangeConsistency)->violations($ranges, $numeric);
}

test('accepts strictly ordered numeric bounds and optional critical limits', function (array $range) {
    expect(referenceRangeConsistencyViolations([$range]))->toBe([]);
})->with([
    'without critical limits' => [referenceRangeConsistencyRange()],
    'with critical low only' => [referenceRangeConsistencyRange(['critical_low' => '7'])],
    'with critical high only' => [referenceRangeConsistencyRange(['critical_high' => '20'])],
    'with both critical limits' => [referenceRangeConsistencyRange([
        'critical_low' => '7',
        'critical_high' => '20',
    ])],
    'with negative bounds' => [referenceRangeConsistencyRange([
        'low' => '-5',
        'high' => '5',
        'critical_low' => '-10',
        'critical_high' => '10',
    ])],
]);

test('flags numeric bounds that do not satisfy critical low < low < high < critical high', function (array $range, string $type) {
    expect(referenceRangeConsistencyViolations([$range]))->toBe([
        ['type' => $type, 'index' => 0, 'other' => null],
    ]);
})->with([
    'low equals high' => [
        referenceRangeConsistencyRange(['low' => '12.0000', 'high' => '12']),
        'low_not_less_than_high',
    ],
    'low above high' => [
        referenceRangeConsistencyRange(['low' => '18', 'high' => '17.5']),
        'low_not_less_than_high',
    ],
    'critical low equals low' => [
        referenceRangeConsistencyRange(['critical_low' => '12']),
        'critical_low_not_less_than_low',
    ],
    'critical low above low' => [
        referenceRangeConsistencyRange(['critical_low' => '12.0001']),
        'critical_low_not_less_than_low',
    ],
    'critical high equals high' => [
        referenceRangeConsistencyRange(['critical_high' => '17.5000']),
        'critical_high_not_greater_than_high',
    ],
    'critical high below high' => [
        referenceRangeConsistencyRange(['critical_high' => '17.4999']),
        'critical_high_not_greater_than_high',
    ],
]);

test('reports both critical bound violations on the same range', function () {
    $violations = referenceRangeConsistencyViolations([
        referenceRangeConsistencyRange([
            'critical_low' => '12',
            'critical_high' => '17.5',
        ]),
    ]);

    expect($violations)->toBe([
        ['type' => 'critical_low_not_less_than_low', 'index' => 0, 'other' => null],
        ['type' => 'critical_high_not_greater_than_high', 'index' => 0, 'other' => null],
    ]);
});

test('accepts ordered, equal and open-ended age bands', function (?int $ageMin, ?int $ageMax) {
    $violations = referenceRangeConsistencyViolations([
        referenceRangeConsistencyRange([
            'age_min_months' => $ageMin,
            'age_max_months' => $ageMax,
        ]),
    ]);

    expect($violations)->toBe([]);
})->with([
    'both open' => [null, null],
    'minimum only' => [12, null],
    'maximum only' => [null, 24],
    'ordered band' => [12, 24],
    'single month band' => [12, 12],
    'zero-width band' => [0, 0],
]);

test('flags age bands whose minimum is above their maximum', function (int $ageMin, int $ageMax) {
    $violations = referenceRangeConsistencyViolations([
        referenceRangeConsistencyRange([
            'age_min_months' => $ageMin,
            'age_max_months' => $ageMax,
        ]),
    ]);

    expect($violations)->toBe([
        ['type' => 'age_min_after_age_max', 'index' => 0, 'other' => null],
    ]);
})->with([
    'one month above' => [13, 12],
    'far above' => [24, 12],
    'maximum above zero' => [1560, 0],
]);

test('allows overlapping age bands across different gender groups including the any fallback', function () {
    $violations = referenceRangeConsistencyViolations([
        referenceRangeConsistencyRange([
            'gender' => 'any',
            'age_min_months' => 0,
            'age_max_months' => 12,
        ]),
        referenceRangeConsistencyRange([
            'gender' => 'male',
            'age_min_months' => 0,
            'age_max_months' => 12,
        ]),
        referenceRangeConsistencyRange([
            'gender' => 'female',
            'age_min_months' => 0,
            'age_max_months' => 12,
        ]),
        referenceRangeConsistencyRange([
            'gender' => 'male',
            'age_min_months' => 13,
            'age_max_months' => 24,
        ]),
    ]);

    expect($violations)->toBe([]);
});

test('flags overlapping age bands for ranges of the same gender', function (array $first, array $second) {
    expect(referenceRangeConsistencyViolations([$first, $second]))->toBe([
        ['type' => 'overlap', 'index' => 1, 'other' => 0],
    ]);
})->with([
    'unbounded bands' => [
        referenceRangeConsistencyRange(['gender' => 'male']),
        referenceRangeConsistencyRange(['gender' => 'male', 'low' => '13', 'high' => '18']),
    ],
    'partially overlapping bands' => [
        referenceRangeConsistencyRange([
            'age_min_months' => 0,
            'age_max_months' => 24,
            'low' => '10',
            'high' => '20',
        ]),
        referenceRangeConsistencyRange([
            'age_min_months' => 12,
            'age_max_months' => 36,
            'low' => '11',
            'high' => '21',
        ]),
    ],
    'touching inclusive endpoints' => [
        referenceRangeConsistencyRange([
            'age_min_months' => 0,
            'age_max_months' => 12,
        ]),
        referenceRangeConsistencyRange([
            'age_min_months' => 12,
            'age_max_months' => 24,
        ]),
    ],
    'nested band' => [
        referenceRangeConsistencyRange([
            'age_min_months' => 0,
            'age_max_months' => 100,
        ]),
        referenceRangeConsistencyRange([
            'age_min_months' => 24,
            'age_max_months' => 30,
        ]),
    ],
    'open-ended minimum overlaps later band' => [
        referenceRangeConsistencyRange([
            'age_min_months' => 12,
            'age_max_months' => null,
        ]),
        referenceRangeConsistencyRange([
            'age_min_months' => 24,
            'age_max_months' => 36,
        ]),
    ],
    'open-ended bands overlap' => [
        referenceRangeConsistencyRange([
            'age_min_months' => null,
            'age_max_months' => 24,
        ]),
        referenceRangeConsistencyRange([
            'age_min_months' => 12,
            'age_max_months' => null,
        ]),
    ],
    'unbounded band overlaps bounded band' => [
        referenceRangeConsistencyRange(),
        referenceRangeConsistencyRange([
            'age_min_months' => 216,
            'age_max_months' => 1200,
            'low' => '13',
            'high' => '18',
        ]),
    ],
    'gender matching ignores case and whitespace' => [
        referenceRangeConsistencyRange([
            'gender' => ' Female ',
            'age_min_months' => 0,
            'age_max_months' => 12,
        ]),
        referenceRangeConsistencyRange([
            'gender' => 'female',
            'age_min_months' => 12,
            'age_max_months' => 24,
        ]),
    ],
]);

test('allows adjacent non-overlapping age bands for the same gender', function () {
    $violations = referenceRangeConsistencyViolations([
        referenceRangeConsistencyRange([
            'gender' => 'female',
            'age_min_months' => 0,
            'age_max_months' => 12,
        ]),
        referenceRangeConsistencyRange([
            'gender' => 'female',
            'age_min_months' => 13,
            'age_max_months' => 24,
        ]),
        referenceRangeConsistencyRange([
            'gender' => 'female',
            'age_min_months' => 25,
            'age_max_months' => null,
        ]),
    ]);

    expect($violations)->toBe([]);
});

test('reports each overlapping pair against the later row', function () {
    $violations = referenceRangeConsistencyViolations([
        referenceRangeConsistencyRange([
            'age_min_months' => 0,
            'age_max_months' => 24,
        ]),
        referenceRangeConsistencyRange([
            'age_min_months' => 12,
            'age_max_months' => 36,
        ]),
        referenceRangeConsistencyRange([
            'age_min_months' => 24,
            'age_max_months' => 48,
        ]),
    ]);

    expect($violations)->toBe([
        ['type' => 'overlap', 'index' => 1, 'other' => 0],
        ['type' => 'overlap', 'index' => 2, 'other' => 0],
        ['type' => 'overlap', 'index' => 2, 'other' => 1],
    ]);
});

test('reports exact duplicate ranges without also reporting an overlap', function () {
    $range = referenceRangeConsistencyRange([
        'gender' => 'female',
        'age_min_months' => 12,
        'age_max_months' => 24,
        'low' => '10',
        'high' => '20',
        'critical_low' => '5',
        'critical_high' => '25',
    ]);

    $violations = referenceRangeConsistencyViolations([$range, $range, $range]);

    expect($violations)->toBe([
        ['type' => 'duplicate', 'index' => 1, 'other' => 0],
        ['type' => 'duplicate', 'index' => 2, 'other' => 0],
    ]);
});

test('checks age consistency and duplicates for non-numeric ranges without checking numeric bounds', function () {
    $ranges = [
        referenceRangeConsistencyRange([
            'gender' => 'any',
            'age_min_months' => 0,
            'age_max_months' => 12,
            'low' => '99',
            'high' => '1',
            'critical_low' => '100',
            'critical_high' => '0',
            'text_range' => 'Clear',
        ]),
        referenceRangeConsistencyRange([
            'gender' => 'any',
            'age_min_months' => 12,
            'age_max_months' => 24,
            'low' => '99',
            'high' => '1',
            'critical_low' => '100',
            'critical_high' => '0',
            'text_range' => 'Turbid',
        ]),
    ];

    expect(referenceRangeConsistencyViolations($ranges, numeric: false))->toBe([
        ['type' => 'overlap', 'index' => 1, 'other' => 0],
    ]);

    expect(referenceRangeConsistencyViolations([
        referenceRangeConsistencyRange([
            'age_min_months' => 12,
            'age_max_months' => 6,
            'text_range' => 'Clear',
        ]),
    ], numeric: false))->toBe([
        ['type' => 'age_min_after_age_max', 'index' => 0, 'other' => null],
    ]);

    $textRange = referenceRangeConsistencyRange([
        'low' => null,
        'high' => null,
        'text_range' => 'Clear',
    ]);

    expect(referenceRangeConsistencyViolations([$textRange, $textRange], numeric: false))->toBe([
        ['type' => 'duplicate', 'index' => 1, 'other' => 0],
    ]);
});
