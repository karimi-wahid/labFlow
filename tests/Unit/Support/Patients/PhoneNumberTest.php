<?php

use App\Support\Patients\PhoneNumber;

test('normalizes valid Afghan and international phone numbers to E.164', function (?string $input, ?string $expected) {
    expect(PhoneNumber::normalize($input))->toBe($expected);
})->with([
    'local mobile' => ['0700000001', '+93700000001'],
    'local mobile with spaces' => ['070 000 0001', '+93700000001'],
    'local mobile with dashes' => ['070-000-0001', '+93700000001'],
    'local mobile with parentheses' => ['(070) 000 0001', '+93700000001'],
    'local mobile with dots' => ['070.000.0001', '+93700000001'],
    'padded local mobile' => ['  070 000 0001  ', '+93700000001'],
    'international with plus and spaces' => ['+93 70 000 0001', '+93700000001'],
    'international with trunk zero' => ['+93 (0) 70 000 0001', '+93700000001'],
    'international with double zero prefix' => ['0093 70 000 0001', '+93700000001'],
    'international with double zero and trunk zero' => ['0093 (0) 70 000 0001', '+93700000001'],
    'country code without plus' => ['93700000001', '+93700000001'],
    'kabul landline' => ['020 220 1234', '+93202201234'],
    'other international number' => ['+1 (555) 123-4567', '+15551234567'],
    'other international double zero' => ['0044 20 7946 0958', '+442079460958'],
    'minimum E.164 length' => ['+12345678', '+12345678'],
    'maximum E.164 length' => ['+123456789012345', '+123456789012345'],
    'null input' => [null, null],
    'empty string' => ['', null],
    'whitespace only' => ['   ', null],
    'letters' => ['070 ABC 0001', null],
    'internal plus' => ['070+0000001', null],
    'too short local' => ['07000000', null],
    'too short international' => ['+1234567', null],
    'too long international' => ['+1234567890123456', null],
    'too long Afghan number' => ['+93 70 000 00012', null],
    'leading zero international' => ['+0123456789', null],
    'leading zero double zero' => ['0000', null],
    'trunk zero only' => ['0', null],
    'plus only' => ['+', null],
    'double zero only' => ['00', null],
]);

test('builds a LIKE pattern for full and partial phone searches', function (string $search, ?string $expected) {
    expect(PhoneNumber::searchPattern($search))->toBe($expected);
})->with([
    'partial local number' => ['0700999', '+93700999%'],
    'local number with separators' => ['(070) 099-9', '+93700999%'],
    'full local number' => ['070 099 9888', '+93700999888%'],
    'partial international number' => ['+93 70 099', '+9370099%'],
    'international trunk zero' => ['+93 (0) 79', '+9379%'],
    'double zero prefix' => ['0093 70', '+9370%'],
    'double zero with trunk zero' => ['0093 0 70', '+9370%'],
    'other country' => ['+1 415', '+1415%'],
    'bare digits' => ['999 888', '%999888%'],
    'trunk zero only' => ['0', null],
    'double zero only' => ['00', null],
    'plus only' => ['+', null],
    'leading zero after plus' => ['+0700', null],
    'letters' => ['Ahmad', null],
    'mixed letters and digits' => ['PAT-0001', null],
    'empty' => ['', null],
]);
