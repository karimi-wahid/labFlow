<?php

namespace App\Http\Controllers\Patients;

use App\Actions\Patients\CreatePatient;
use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Http\Requests\Patients\StorePatientRequest;
use App\Models\Patient;
use App\Models\User;
use App\Support\Patients\PatientPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    /**
     * Show the patient directory.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', Patient::class);

        return Inertia::render('patients/index');
    }

    /**
     * Show the form for registering a patient.
     */
    public function create(): Response
    {
        Gate::authorize('create', Patient::class);

        return Inertia::render('patients/create', [
            'genders' => $this->genderOptions(),
        ]);
    }

    /**
     * Register a newly created patient.
     */
    public function store(
        StorePatientRequest $request,
        CreatePatient $createPatient,
    ): RedirectResponse {
        $user = $request->user();

        $patient = $createPatient->handle(
            $request->patientAttributes(),
            $user instanceof User ? $user : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Patient registered.')]);

        return to_route('patients.show', $patient);
    }

    /**
     * Show the patient profile.
     */
    public function show(Patient $patient): Response
    {
        Gate::authorize('view', $patient);

        return Inertia::render('patients/show', [
            'patient' => PatientPayload::from($patient),
        ]);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function genderOptions(): array
    {
        return array_map(
            static fn (Gender $gender): array => [
                'value' => $gender->value,
                'label' => $gender->label(),
            ],
            Gender::cases(),
        );
    }
}
