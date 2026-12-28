<?php

namespace App\Support\Patients;

use App\Enums\Gender;
use App\Models\Patient;

class PatientPayload
{
    /**
     * The patient as the patient pages receive it.
     *
     * @return array{
     *     id: int,
     *     patient_code: string,
     *     full_name: string,
     *     phone: string|null,
     *     gender: string|null,
     *     gender_label: string|null,
     *     age_years: int|null,
     *     age_months: int|null,
     *     date_of_birth: string|null,
     *     address: string|null,
     *     notes: string|null,
     *     created_at: string|null,
     * }
     */
    public static function from(Patient $patient): array
    {
        $gender = $patient->gender !== null
            ? Gender::tryFrom($patient->gender)
            : null;

        return [
            'id' => $patient->id,
            'patient_code' => $patient->patient_code,
            'full_name' => $patient->full_name,
            'phone' => $patient->phone,
            'gender' => $patient->gender,
            'gender_label' => $gender?->label() ?? $patient->gender,
            'age_years' => PatientAge::current($patient),
            'age_months' => $patient->age_months,
            'date_of_birth' => $patient->date_of_birth?->toDateString(),
            'address' => $patient->address,
            'notes' => $patient->notes,
            'created_at' => $patient->created_at?->toIso8601String(),
        ];
    }
}
