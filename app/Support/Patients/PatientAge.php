<?php

namespace App\Support\Patients;

use App\Models\Patient;
use Carbon\CarbonInterface;

class PatientAge
{
    /**
     * Whole years from a date of birth to today.
     */
    public static function fromDateOfBirth(CarbonInterface $dateOfBirth): int
    {
        return (int) $dateOfBirth->copy()->startOfDay()->diffInYears(today());
    }

    /**
     * The patient's age today.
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
}
