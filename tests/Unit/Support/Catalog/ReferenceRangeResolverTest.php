<?php

use App\Models\LabTestComponent;
use App\Models\Order;
use App\Models\ReferenceRange;
use App\Support\Catalog\ReferenceRangeConsistency;
use App\Support\Catalog\ReferenceRangeResolver;

/**
 * @param  array<int, array<string, mixed>>  $ranges
 */
function referenceRangeResolverComponent(array $ranges): LabTestComponent
{
    $component = new LabTestComponent;
    $nextId = 1;
    $models = [];

    foreach ($ranges as $range) {
        $id = $range['id'] ?? $nextId;
        unset($range['id']);

        $model = new ReferenceRange([
            'gender' => 'any',
            'age_min_months' => null,
            'age_max_months' => null,
            'low' => null,
            'high' => null,
            'critical_low' => null,
            'critical_high' => null,
            'text_range' => null,
            ...$range,
        ]);

        $model->setAttribute('id', $id);
        $models[] = $model;
        $nextId = max($nextId + 1, (int) $id + 1);
    }

    $component->setRelation('referenceRanges', collect($models));

    return $component;
}

/**
 * @return array{
 *     gender: string,
 *     age_min_months: int|null,
 *     age_max_months: int|null,
 *     low: string,
 *     high: string,
 *     critical_low: null,
 *     critical_high: null,
 *     text_range: null,
 * }
 */
function referenceRangeResolverRange(string $gender, ?int $ageMin = null, ?int $ageMax = null): array
{
    return [
        'gender' => $gender,
        'age_min_months' => $ageMin,
        'age_max_months' => $ageMax,
        'low' => '10',
        'high' => '20',
        'critical_low' => null,
        'critical_high' => null,
        'text_range' => null,
    ];
}

test('resolver picks the most specific range for every combination of available tiers', function (array $available, ?int $expectedId) {
    $definitions = [
        'any' => ['id' => 1, 'gender' => 'any'],
        'age' => ['id' => 2, 'gender' => 'any', 'age_min_months' => 216, 'age_max_months' => 1200],
        'gender' => ['id' => 3, 'gender' => 'female'],
        'gender_age' => ['id' => 4, 'gender' => 'female', 'age_min_months' => 216, 'age_max_months' => 1200],
    ];

    $ranges = array_map(
        static fn (string $key): array => $definitions[$key],
        array_reverse($available),
    );

    $resolved = (new ReferenceRangeResolver)->resolve(
        referenceRangeResolverComponent($ranges),
        'female',
        360,
    );

    expect($resolved?->id)->toBe($expectedId);
})->with([
    'no ranges' => [[], null],
    'any only' => [['any'], 1],
    'age only' => [['age'], 2],
    'age beats any' => [['any', 'age'], 2],
    'gender only' => [['gender'], 3],
    'gender beats any' => [['any', 'gender'], 3],
    'gender beats age' => [['age', 'gender'], 3],
    'gender beats age and any' => [['any', 'age', 'gender'], 3],
    'gender and age only' => [['gender_age'], 4],
    'gender and age beats any' => [['any', 'gender_age'], 4],
    'gender and age beats age' => [['age', 'gender_age'], 4],
    'gender and age beats age and any' => [['any', 'age', 'gender_age'], 4],
    'gender and age beats gender' => [['gender', 'gender_age'], 4],
    'gender and age beats gender and any' => [['any', 'gender', 'gender_age'], 4],
    'gender and age beats age and gender' => [['age', 'gender', 'gender_age'], 4],
    'gender and age beats all' => [['any', 'age', 'gender', 'gender_age'], 4],
]);

test('resolver matches patient gender against any, male and female ranges', function (?string $patientGender, string $rangeGender, bool $matches) {
    $resolved = (new ReferenceRangeResolver)->resolve(
        referenceRangeResolverComponent([
            ['id' => 11, 'gender' => $rangeGender],
        ]),
        $patientGender,
        360,
    );

    expect($resolved?->id)->toBe($matches ? 11 : null);
})->with([
    'unknown patient with any' => [null, 'any', true],
    'unknown patient with male' => [null, 'male', false],
    'unknown patient with female' => [null, 'female', false],
    'blank patient with any' => ['   ', 'any', true],
    'blank patient with male' => ['   ', 'male', false],
    'male patient with any' => ['male', 'any', true],
    'male patient with male' => ['male', 'male', true],
    'male patient with female' => ['male', 'female', false],
    'female patient with any' => ['female', 'any', true],
    'female patient with male' => ['female', 'male', false],
    'female patient with female' => ['female', 'female', true],
    'mixed-case patient gender' => [' FeMale ', 'female', true],
    'mixed-case range gender' => ['male', ' MALE ', true],
    'mixed-case mismatch' => ['female', ' MALE ', false],
]);

test('resolver matches inclusive and open-ended age bounds', function (?int $ageMin, ?int $ageMax, ?int $ageMonths, bool $matches) {
    $resolved = (new ReferenceRangeResolver)->resolve(
        referenceRangeResolverComponent([
            [
                'id' => 7,
                'gender' => 'any',
                'age_min_months' => $ageMin,
                'age_max_months' => $ageMax,
            ],
        ]),
        'female',
        $ageMonths,
    );

    expect($resolved?->id)->toBe($matches ? 7 : null);
})->with([
    'unbounded with unknown age' => [null, null, null, true],
    'unbounded with zero age' => [null, null, 0, true],
    'bounded with unknown age' => [12, 24, null, false],
    'min-only with unknown age' => [12, null, null, false],
    'max-only with unknown age' => [null, 24, null, false],
    'below minimum' => [12, 24, 11, false],
    'at minimum' => [12, 24, 12, true],
    'inside band' => [12, 24, 18, true],
    'at maximum' => [12, 24, 24, true],
    'above maximum' => [12, 24, 25, false],
    'min-only below minimum' => [12, null, 11, false],
    'min-only at minimum' => [12, null, 12, true],
    'min-only above minimum' => [12, null, 10_000, true],
    'max-only at zero' => [null, 24, 0, true],
    'max-only at maximum' => [null, 24, 24, true],
    'max-only above maximum' => [null, 24, 25, false],
    'single-month band inside' => [5, 5, 5, true],
    'single-month band outside' => [5, 5, 6, false],
]);

test('resolver for an order uses the order snapshot age and gender', function () {
    $component = referenceRangeResolverComponent([
        ['id' => 1, 'gender' => 'female', 'age_min_months' => 0, 'age_max_months' => 12],
        ['id' => 2, 'gender' => 'male', 'age_min_months' => 0, 'age_max_months' => 12],
        ['id' => 3, 'gender' => 'female', 'age_min_months' => 13, 'age_max_months' => null],
    ]);
    $order = new Order([
        'patient_age_months' => 8,
        'patient_gender' => 'female',
    ]);

    expect((new ReferenceRangeResolver)->resolveForOrder($component, $order)?->id)->toBe(1);

    $order->patient_age_months = 408;
    $order->patient_gender = 'male';

    expect((new ReferenceRangeResolver)->resolveForOrder($component, $order))->toBeNull();
});

test('resolver skips age-bounded ranges when age is unknown and specific genders when gender is unknown', function () {
    $component = referenceRangeResolverComponent([
        ['id' => 1, 'gender' => 'any'],
        ['id' => 2, 'gender' => 'any', 'age_min_months' => 0, 'age_max_months' => 1200],
        ['id' => 3, 'gender' => 'female'],
        ['id' => 4, 'gender' => 'female', 'age_min_months' => 216, 'age_max_months' => 1200],
    ]);

    $resolver = new ReferenceRangeResolver;

    expect($resolver->resolve($component, 'female', null)?->id)->toBe(3)
        ->and($resolver->resolve($component, 'female', 360)?->id)->toBe(4)
        ->and($resolver->resolve($component, null, null)?->id)->toBe(1)
        ->and($resolver->resolve($component, null, 360)?->id)->toBe(2);
});

test('resolver tie-breaks equally specific matches by the earliest range id', function (array $ranges, int $expectedId) {
    $resolved = (new ReferenceRangeResolver)->resolve(
        referenceRangeResolverComponent($ranges),
        'female',
        360,
    );

    expect($resolved?->id)->toBe($expectedId);
})->with([
    'any ranges' => [[
        ['id' => 5, 'gender' => 'any'],
        ['id' => 2, 'gender' => 'any'],
    ], 2],
    'gender ranges' => [[
        ['id' => 10, 'gender' => 'female'],
        ['id' => 3, 'gender' => 'female'],
    ], 3],
    'age ranges' => [[
        ['id' => 8, 'gender' => 'any', 'age_min_months' => 0, 'age_max_months' => 1200],
        ['id' => 4, 'gender' => 'any', 'age_min_months' => 216, 'age_max_months' => 1200],
    ], 4],
    'gender and age ranges' => [[
        ['id' => 9, 'gender' => 'female', 'age_min_months' => 216, 'age_max_months' => 1200],
        ['id' => 7, 'gender' => 'female', 'age_min_months' => 0, 'age_max_months' => 1200],
    ], 7],
    'highest specificity beats a lower id' => [[
        ['id' => 1, 'gender' => 'any'],
        ['id' => 50, 'gender' => 'female'],
    ], 50],
    'specificity order is independent of list order' => [[
        ['id' => 1, 'gender' => 'any'],
        ['id' => 2, 'gender' => 'female'],
        ['id' => 99, 'gender' => 'female', 'age_min_months' => 216, 'age_max_months' => 1200],
        ['id' => 3, 'gender' => 'any', 'age_min_months' => 216, 'age_max_months' => 1200],
    ], 99],
]);

test('resolver never matches two consistent ranges at the same specificity', function (array $ranges) {
    expect((new ReferenceRangeConsistency)->violations($ranges, true))->toBe([]);

    $count = count($ranges);
    $inOrder = [];
    $reversed = [];

    foreach (array_values($ranges) as $position => $range) {
        $inOrder[] = ['id' => $position + 1, ...$range];
        $reversed[] = ['id' => $count - $position, ...$range];
    }

    $inOrderComponent = referenceRangeResolverComponent($inOrder);
    $reversedComponent = referenceRangeResolverComponent($reversed);
    $resolver = new ReferenceRangeResolver;
    $band = fn (?ReferenceRange $range): ?array => $range === null
        ? null
        : [$range->gender, $range->age_min_months, $range->age_max_months];

    foreach ([null, 'male', 'female'] as $patientGender) {
        foreach ([null, 0, 5, 12, 13, 14, 24, 25, 100] as $patientAge) {
            expect($band($resolver->resolve($reversedComponent, $patientGender, $patientAge)))
                ->toBe($band($resolver->resolve($inOrderComponent, $patientGender, $patientAge)));
        }
    }
})->with([
    'fallback and gender age bands' => [[
        referenceRangeResolverRange('any'),
        referenceRangeResolverRange('male', 0, 12),
        referenceRangeResolverRange('male', 13, null),
        referenceRangeResolverRange('female', null, 24),
        referenceRangeResolverRange('female', 25, null),
    ]],
    'gender fallback for each gender' => [[
        referenceRangeResolverRange('any'),
        referenceRangeResolverRange('male'),
        referenceRangeResolverRange('female'),
    ]],
    'age-only and gender-age bands' => [[
        referenceRangeResolverRange('any', 0, 12),
        referenceRangeResolverRange('any', 13, null),
        referenceRangeResolverRange('male', 0, 12),
        referenceRangeResolverRange('female', 0, 12),
    ]],
    'gender only beats age only' => [[
        referenceRangeResolverRange('any', 0, 12),
        referenceRangeResolverRange('any', 13, 24),
        referenceRangeResolverRange('female'),
    ]],
    'single-month, open-ended and unbounded bands' => [[
        referenceRangeResolverRange('any', null, 12),
        referenceRangeResolverRange('any', 13, 13),
        referenceRangeResolverRange('any', 14, null),
        referenceRangeResolverRange('female', 12, 12),
        referenceRangeResolverRange('male'),
    ]],
]);
