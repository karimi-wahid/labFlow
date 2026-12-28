<?php

namespace App\Support\Patients;

use App\Models\Patient;
use Carbon\CarbonInterface;

class PatientAge
{
    /**
     * Whole years from a date of birth to today, or another date.
     */
    public static function fromDateOfBirth(CarbonInterface $dateOfBirth, ?CarbonInterface $asOf = null): int
    {
        return max(0, (int) $dateOfBirth->copy()->startOfDay()->diffInYears($asOf ?? today()));
    }

    /**
     * Whole months from a date of birth to today, or another date.
     */
    public static function monthsFromDateOfBirth(CarbonInterface $dateOfBirth, ?CarbonInterface $asOf = null): int
    {
        $birth = $dateOfBirth->copy()->startOfDay();
        $date = ($asOf ?? today())->copy()->startOfDay();

        if ($date->lt($birth)) {
            return 0;
        }

        $months = (($date->year - $birth->year) * 12) + ($date->month - $birth->month);
        $dayOfMonth = min($birth->day, $date->copy()->endOfMonth()->day);

        if ($date->day < $dayOfMonth) {
            $months--;
        }

        return max(0, $months);
    }

    /**
     * The patient's age in whole months today, or on another date.
     *
     * A date of birth always takes precedence, because the stored age goes
     * stale after each birthday. Without one, a patient under one year uses
     * the age in months entered at registration, and older patients use the
     * stored age in whole years.
     */
    public static function months(Patient $patient, ?CarbonInterface $asOf = null): ?int
    {
        if ($patient->date_of_birth !== null) {
            return self::monthsFromDateOfBirth($patient->date_of_birth, $asOf);
        }

        if ($patient->age_years === null || $patient->age_years === 0) {
            return $patient->age_months;
        }

        return $patient->age_years * 12;
    }

    /**
     * The patient's age today in whole years.
     *
     * With a date of birth the age is worked out from it, because the age
     * stored at registration goes stale after each birthday. Without one,
     * the stored age is all there is.
     */
    public static function current(Patient $patient): ?int
    {
        return $patient->date_of_birth !== null
            ? self::fromDateOfBirth($patient->date_of_birth)
            : $patient->age_years;
    }

    /**
     * Format an age snapshot in months for display on reports.
     */
    public static function formatMonths(?int $months): ?string
    {
        if ($months === null) {
            return null;
        }

        $months = max(0, $months);

        if ($months < 12) {
            return $months === 1 ? '1 month' : "{$months} months";
        }

        $years = intdiv($months, 12);
        $remainingMonths = $months % 12;
        $label = $years === 1 ? '1 year' : "{$years} years";

        if ($remainingMonths > 0) {
            $label .= $remainingMonths === 1
                ? ' 1 month'
                : " {$remainingMonths} months";
        }

        return $label;
    }
}
