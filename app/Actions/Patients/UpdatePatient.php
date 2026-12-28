<?php

namespace App\Actions\Patients;

use App\Models\Patient;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

class UpdatePatient
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Update a patient in the active tenant and record which fields changed.
     *
     * The audit entry links to the patient and keeps only the patient code
     * and changed field names, so contact details and the date of birth are
     * not copied into the append-only trail.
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
    public function handle(Patient $patient, array $attributes, ?User $actor = null): Patient
    {
        return DB::transaction(function () use ($patient, $attributes, $actor): Patient {
            $lockedPatient = Patient::query()
                ->lockForUpdate()
                ->findOrFail($patient->id);

            $lockedPatient->fill($attributes);
            $changedFields = array_keys($lockedPatient->getDirty());

            if ($changedFields === []) {
                return $lockedPatient;
            }

            sort($changedFields);

            $lockedPatient->save();

            $this->auditLogger->log(
                'patient.updated',
                $lockedPatient,
                'Patient updated.',
                [
                    'patient_code' => $lockedPatient->patient_code,
                    'changed_fields' => $changedFields,
                ],
                $actor,
            );

            return $lockedPatient;
        });
    }
}
