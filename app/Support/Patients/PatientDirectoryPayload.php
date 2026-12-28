<?php

namespace App\Support\Patients;

use App\Enums\Gender;
use App\Models\Patient;
use Illuminate\Support\Carbon;

class PatientDirectoryPayload
{
    /**
     * The patient as a row in the patient directory receives it.
     *
     * @return array{
     *     id: int,
     *     patient_code: string,
     *     full_name: string,
     *     phone: string|null,
     *     gender: string|null,
     *     gender_label: string|null,
     *     age_years: int|null,
     *     last_visit_at: string|null,
     * }
     */
    public static function from(Patient $patient): array
    {
        $gender = $patient->gender !== null
            ? Gender::tryFrom($patient->gender)
            : null;
        $lastVisitAt = $patient->getAttribute('last_visit_at');

        return [
            'id' => $patient->id,
            'patient_code' => $patient->patient_code,
            'full_name' => $patient->full_name,
            'phone' => $patient->phone,
            'gender' => $patient->gender,
            'gender_label' => $gender?->label() ?? $patient->gender,
            'age_years' => PatientAge::current($patient),
            'last_visit_at' => is_string($lastVisitAt)
                ? Carbon::parse($lastVisitAt)->toIso8601String()
                : null,
        ];
    }
}
