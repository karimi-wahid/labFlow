<?php

namespace App\Actions\Patients;

use App\Enums\DocumentType;
use App\Models\Patient;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Numbering\DocumentNumberGenerator;
use Illuminate\Support\Facades\DB;

class CreatePatient
{
    public function __construct(
        private readonly DocumentNumberGenerator $documentNumbers,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Register a patient in the active tenant and record it in the audit trail.
     *
     * The audit entry links to the patient and keeps only the code, gender and
     * age, so contact details and the date of birth are not copied into the
     * append-only trail.
     *
     * @param  array{
     *     full_name: string,
     *     phone: string,
     *     gender: string,
     *     age_years: int,
     *     age_months: int|null,
     *     date_of_birth: string|null,
     *     address: string|null,
     *     notes: string|null,
     * }  $attributes
     */
    public function handle(array $attributes, ?User $creator = null): Patient
    {
        return DB::transaction(function () use ($attributes, $creator): Patient {
            $patient = Patient::query()->create([
                'patient_code' => $this->documentNumbers->generate(DocumentType::Patient),
                'full_name' => $attributes['full_name'],
                'phone' => $attributes['phone'],
                'gender' => $attributes['gender'],
                'age_years' => $attributes['age_years'],
                'age_months' => $attributes['age_months'],
                'date_of_birth' => $attributes['date_of_birth'],
                'address' => $attributes['address'],
                'notes' => $attributes['notes'],
                'created_by' => $creator?->id,
            ]);

            $this->auditLogger->log(
                'patient.created',
                $patient,
                'Patient registered.',
                [
                    'patient_code' => $patient->patient_code,
                    'gender' => $patient->gender,
                    'age_years' => $patient->age_years,
                ],
                $creator,
            );

            return $patient;
        });
    }
}
