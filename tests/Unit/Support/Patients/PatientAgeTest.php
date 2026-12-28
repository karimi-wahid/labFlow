<?php

use App\Models\Patient;
use App\Support\Patients\PatientAge;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(TestCase::class);

/**
 * @param  array<string, mixed>  $attributes
 */
function patientAgeRecord(array $attributes = []): Patient
{
    return new Patient([
        'full_name' => 'Test Patient',
        'age_years' => 0,
        'age_months' => null,
        'date_of_birth' => null,
        ...$attributes,
    ]);
}

test('age in months comes from the date of birth before the entered age', function () {
    $this->travelTo(Carbon::parse('2026-06-15 10:00:00'));

    $patient = patientAgeRecord([
        'date_of_birth' => '2025-03-15',
        'age_years' => 0,
        'age_months' => 11,
    ]);

    expect(PatientAge::months($patient, Carbon::parse('2026-03-14')))->toBe(11)
        ->and(PatientAge::months($patient, Carbon::parse('2026-03-15')))->toBe(12)
        ->and(PatientAge::months($patient, Carbon::parse('2026-06-15')))->toBe(15)
        ->and(PatientAge::months($patient))->toBe(15);
});

test('age in months counts from the entered months for infants without a date of birth', function () {
    $infant = patientAgeRecord([
        'age_years' => 0,
        'age_months' => 7,
    ]);

    expect(PatientAge::months($infant, Carbon::parse('2026-06-15')))->toBe(7)
        ->and(PatientAge::months(patientAgeRecord(['age_months' => 0]), Carbon::parse('2026-06-15')))->toBe(0)
        ->and(PatientAge::months(patientAgeRecord()))->toBeNull();
});

test('age in months handles month ends around a date of birth', function () {
    $patient = patientAgeRecord([
        'date_of_birth' => '2025-01-31',
    ]);

    expect(PatientAge::months($patient, Carbon::parse('2025-02-27')))->toBe(0)
        ->and(PatientAge::months($patient, Carbon::parse('2025-02-28')))->toBe(1)
        ->and(PatientAge::months($patient, Carbon::parse('2025-03-30')))->toBe(1)
        ->and(PatientAge::months($patient, Carbon::parse('2025-03-31')))->toBe(2);
});

test('birthday between order date and result entry does not change the order age snapshot', function () {
    $patient = patientAgeRecord([
        'date_of_birth' => '2025-06-15',
    ]);
    $orderDate = Carbon::parse('2026-06-14 09:00:00');
    $resultEntryDate = Carbon::parse('2026-06-16 09:00:00');
    $snapshot = PatientAge::months($patient, $orderDate);

    expect($snapshot)->toBe(11)
        ->and(PatientAge::months($patient, $resultEntryDate))->toBe(12)
        ->and($snapshot)->toBe(11)
        ->and(PatientAge::formatMonths($snapshot))->toBe('11 months');
});

test('patients over 120 months use their age in years and stay above infant ranges', function () {
    $elevenYearOld = patientAgeRecord(['age_years' => 11]);
    $withDateOfBirth = patientAgeRecord(['date_of_birth' => '2015-06-15']);

    expect(PatientAge::months($elevenYearOld, Carbon::parse('2026-06-15')))->toBe(132)
        ->and(PatientAge::months($withDateOfBirth, Carbon::parse('2026-06-15')))->toBe(132)
        ->and(PatientAge::months(patientAgeRecord(['age_years' => 120])))->toBe(1440)
        ->and(PatientAge::formatMonths(132))->toBe('11 years');
});

test('age snapshots format months and years for reports', function (?int $months, ?string $expected) {
    expect(PatientAge::formatMonths($months))->toBe($expected);
})->with([
    'unknown' => [null, null],
    'newborn' => [0, '0 months'],
    'one month' => [1, '1 month'],
    'eleven months' => [11, '11 months'],
    'one year' => [12, '1 year'],
    'one year one month' => [13, '1 year 1 month'],
    'two years' => [24, '2 years'],
    'adult' => [410, '34 years 2 months'],
]);
