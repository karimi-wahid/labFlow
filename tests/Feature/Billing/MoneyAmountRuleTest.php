<?php

use App\Rules\MoneyAmount;
use Illuminate\Support\Facades\Validator;

/**
 * @return array<string, array{0: mixed, 1: string}>
 */
function invalidMoneyAmounts(): array
{
    return [
        'array' => [[100], 'The price must be an AFN amount.'],
        'boolean' => [true, 'The price must be an AFN amount.'],
        'negative string' => ['-1', 'The price must not be negative.'],
        'negative integer' => [-5, 'The price must not be negative.'],
        'negative float' => [-0.5, 'The price must not be negative.'],
        'three decimals' => ['1.234', 'The price must be a valid AFN amount with at most two decimal places.'],
        'float with three decimals' => [12.345, 'The price must be a valid AFN amount with at most two decimal places.'],
        'float arithmetic artifact' => [0.1 + 0.2, 'The price must be a valid AFN amount with at most two decimal places.'],
        'text' => ['abc', 'The price must be a valid AFN amount with at most two decimal places.'],
        'scientific notation' => ['1e3', 'The price must be a valid AFN amount with at most two decimal places.'],
        'overflow' => ['92233720368547758.08', 'The price must be a valid AFN amount with at most two decimal places.'],
    ];
}

test('accepts non-negative major-unit AFN inputs', function (string|int|float $value) {
    $validator = Validator::make(
        ['price' => $value],
        ['price' => [new MoneyAmount]],
    );

    expect($validator->passes())->toBeTrue();
})->with([
    'zero integer' => [0],
    'zero string' => ['0'],
    'whole amount' => ['1250'],
    'fractional amount' => ['1250.50'],
    'one pul' => ['0.01'],
    'integer major units' => [350],
    'json float' => [1250.5],
    'maximum amount' => ['92233720368547758.07'],
]);

test('rejects invalid money inputs with a validation error', function (mixed $value, string $message) {
    $validator = Validator::make(
        ['price' => $value],
        ['price' => [new MoneyAmount]],
    );

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->first('price'))->toBe($message);
})->with(invalidMoneyAmounts());

test('money rule uses the custom attribute name in its message', function () {
    $validator = Validator::make(
        ['unit_price' => '-1'],
        ['unit_price' => [new MoneyAmount]],
        attributes: ['unit_price' => 'test price'],
    );

    expect($validator->errors()->first('unit_price'))->toBe('The test price must not be negative.');
});

test('positive money accepts amounts above zero', function (string|int $value) {
    $validator = Validator::make(
        ['payment' => $value],
        ['payment' => [MoneyAmount::positive()]],
    );

    expect($validator->passes())->toBeTrue();
})->with([
    'one pul' => ['0.01'],
    'whole amount' => [100],
]);

test('positive money rejects zero and negative values', function (string|int $value, string $message) {
    $validator = Validator::make(
        ['payment' => $value],
        ['payment' => [MoneyAmount::positive()]],
    );

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->first('payment'))->toBe($message);
})->with([
    'zero string' => ['0', 'The payment must be greater than zero.'],
    'zero integer' => [0, 'The payment must be greater than zero.'],
    'negative amount' => ['-0.01', 'The payment must not be negative.'],
]);

test('money rule rejects an amount above the configured maximum', function () {
    $validator = Validator::make(
        ['payment' => '1250.01'],
        ['payment' => [MoneyAmount::positive(maxMinor: 125_000)]],
    );

    expect($validator->fails())->toBeTrue();
    expect($validator->errors()->first('payment'))->toBe('The payment must not exceed AFN 1,250.');
});

test('money rule accepts an amount equal to the configured maximum and positive minimum', function () {
    $validator = Validator::make(
        ['payment' => '1250'],
        ['payment' => [MoneyAmount::positive(maxMinor: 125_000)]],
    );

    expect($validator->passes())->toBeTrue();
});

test('money rule rejects a negative maximum', function () {
    expect(fn () => new MoneyAmount(maxMinor: -1))->toThrow(InvalidArgumentException::class);
});
