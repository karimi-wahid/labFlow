<?php

use App\Support\Billing\Money;

test('formats integer minor units as AFN amounts', function (int $minor, string $expected) {
    expect(Money::format($minor))->toBe($expected);
})->with([
    'zero' => [0, 'AFN 0'],
    'one pul' => [1, 'AFN 0.01'],
    'whole amount' => [125_000, 'AFN 1,250'],
    'fractional amount' => [125_050, 'AFN 1,250.50'],
    'single decimal digit' => [125_005, 'AFN 1,250.05'],
    'thousands separators' => [123_456_700, 'AFN 1,234,567'],
    'below one afghani' => [99, 'AFN 0.99'],
    'negative whole amount' => [-125_000, '-AFN 1,250'],
    'negative fractional amount' => [-125_050, '-AFN 1,250.50'],
    'negative small amount' => [-5, '-AFN 0.05'],
    'maximum integer amount' => [PHP_INT_MAX, 'AFN 92,233,720,368,547,758.07'],
    'minimum integer amount' => [PHP_INT_MIN, '-AFN 92,233,720,368,547,758.08'],
]);

test('renders minor units as plain major-unit input amounts that round-trip', function (int $minor, string $expected) {
    expect(Money::toMajorString($minor))->toBe($expected)
        ->and(Money::toMinor($expected))->toBe($minor);
})->with([
    'zero' => [0, '0'],
    'one pul' => [1, '0.01'],
    'whole amount without grouping' => [125_000, '1250'],
    'fractional amount' => [125_050, '1250.50'],
    'single decimal digit' => [125_005, '1250.05'],
    'negative fractional amount' => [-125_050, '-1250.50'],
    'negative small amount' => [-5, '-0.05'],
    'maximum integer amount' => [PHP_INT_MAX, '92233720368547758.07'],
]);

test('calculates percentage discounts with half-up rounding', function (int $minor, int $percentage, int $expected) {
    expect(Money::percentageOf($minor, $percentage))->toBe($expected);
})->with([
    'zero amount' => [0, 10, 0],
    'zero percent' => [125_000, 0, 0],
    'whole percentage' => [125_000, 10, 12_500],
    'fraction below half rounds down' => [1_004, 10, 100],
    'exact half rounds up' => [1_005, 10, 101],
    'fraction above half rounds up' => [1_006, 10, 101],
    'three percent just below half' => [12_349, 3, 370],
    'three percent exact half' => [12_350, 3, 371],
    'half of one pul rounds up' => [1, 50, 1],
    'half of three puls rounds up' => [3, 50, 2],
    'forty-nine percent of one pul rounds down' => [1, 49, 0],
    'full percentage is exact' => [125_050, 100, 125_050],
    'large amount' => [150_000_000_000, 5, 7_500_000_000],
    'maximum integer full percentage' => [PHP_INT_MAX, 100, PHP_INT_MAX],
]);

test('rejects negative percentage amounts and percentages outside zero to one hundred', function (int $minor, int $percentage) {
    expect(fn () => Money::percentageOf($minor, $percentage))->toThrow(InvalidArgumentException::class);
})->with([
    'negative amount' => [-1, 10],
    'negative percentage' => [100, -1],
    'over one hundred percent' => [100, 101],
]);

test('parses major-unit AFN inputs into integer minor units without float arithmetic', function (string|int|float $major, int $expected) {
    expect(Money::toMinor($major))->toBe($expected);
})->with([
    'integer major units' => [1250, 125_000],
    'zero integer' => [0, 0],
    'whole string' => ['1250', 125_000],
    'padded string' => [' 1250 ', 125_000],
    'single decimal digit' => ['1250.5', 125_050],
    'two decimal digits' => ['1250.50', 125_050],
    'fraction below one' => ['0.05', 5],
    'leading zeros' => ['00012.30', 1_230],
    'negative amount' => ['-12.34', -1_234],
    'negative zero' => ['-0.00', 0],
    'maximum string' => ['92233720368547758.07', PHP_INT_MAX],
    'maximum integer major units' => [92_233_720_368_547_758, 9_223_372_036_854_775_800],
    'json float' => [1250.5, 125_050],
    'json whole float' => [1250.0, 125_000],
    'json small float' => [0.1, 10],
    'json negative zero float' => [-0.0, 0],
]);

test('rejects malformed or oversized major-unit AFN inputs', function (string|int|float $major) {
    expect(fn () => Money::toMinor($major))->toThrow(InvalidArgumentException::class);
})->with([
    'empty' => [''],
    'text' => ['abc'],
    'three decimals' => ['1.234'],
    'trailing decimal point' => ['1.'],
    'leading decimal point' => ['.50'],
    'scientific notation' => ['1e3'],
    'thousands separator' => ['1,250'],
    'double minus' => ['--1'],
    'plus sign' => ['+1'],
    'integer overflow' => [92_233_720_368_547_759],
    'string overflow' => ['92233720368547758.08'],
    'negative string overflow' => ['-92233720368547758.08'],
    'negative integer overflow' => [-92_233_720_368_547_759],
    'float with three decimals' => [12.345],
    'float arithmetic artifact' => [0.1 + 0.2],
    'float in scientific notation' => [1.0E+20],
    'infinite float' => [INF],
    'not a number float' => [NAN],
]);
