<?php

namespace App\Http\Controllers\Patients;

use App\Actions\Patients\CreatePatient;
use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Http\Requests\Patients\StorePatientRequest;
use App\Models\Patient;
use App\Models\User;
use App\Support\Patients\PatientDirectoryPayload;
use App\Support\Patients\PatientPayload;
use App\Support\Patients\PhoneNumber;
use App\Support\Search\TextSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    /**
     * Show the patient directory.
     *
     * A page past the end redirects to the last page, keeping the filters.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        Gate::authorize('viewAny', Patient::class);

        $search = TextSearch::term($request);
        $genderInput = $request->query('gender');
        $gender = is_string($genderInput) && Gender::tryFrom($genderInput) !== null
            ? $genderInput
            : '';

        $patients = Patient::query()
            ->withMax('orders as last_visit_at', 'created_at')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $phonePattern = PhoneNumber::searchPattern($search);

                $query->where(function (Builder $query) use ($search, $phonePattern): void {
                    TextSearch::orWhereContains($query, ['full_name', 'patient_code'], $search);

                    if ($phonePattern !== null) {
                        $query->orWhere('phone', 'like', $phonePattern);
                    }
                });
            })
            ->when($gender !== '', fn (Builder $query): Builder => $query->where('gender', $gender))
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        if ($patients->isEmpty() && $patients->currentPage() > 1) {
            return redirect()->to($patients->url($patients->lastPage()));
        }

        $patients->through(PatientDirectoryPayload::from(...));

        return Inertia::render('patients/index', [
            'patients' => $patients,
            'genders' => $this->genderOptions(),
            'filters' => [
                'search' => $search,
                'gender' => $gender,
            ],
        ]);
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
