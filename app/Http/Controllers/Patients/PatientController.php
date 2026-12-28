<?php

namespace App\Http\Controllers\Patients;

use App\Actions\Patients\CreatePatient;
use App\Actions\Patients\UpdatePatient;
use App\Enums\Gender;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Patients\StorePatientRequest;
use App\Http\Requests\Patients\UpdatePatientRequest;
use App\Models\Order;
use App\Models\Patient;
use App\Models\User;
use App\Support\Orders\OrderHistoryPayload;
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
     * Most orders the profile's history table shows, newest first.
     */
    public const int ORDER_HISTORY_LIMIT = 50;

    /**
     * Most existing patients the duplicate phone warning lists.
     */
    public const int DUPLICATE_PATIENT_LIMIT = 5;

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
        $attributes = $request->patientAttributes();

        if (! $request->shouldConfirmDuplicate()) {
            $duplicates = Patient::query()
                ->withMax('orders as last_visit_at', 'created_at')
                ->where('phone', $attributes['phone'])
                ->latest()
                ->orderByDesc('id')
                ->limit(self::DUPLICATE_PATIENT_LIMIT)
                ->get();

            if ($duplicates->isNotEmpty()) {
                Inertia::flash('duplicate_warning', [
                    'phone' => $attributes['phone'],
                    'patients' => $duplicates
                        ->map(static fn (Patient $patient): array => PatientDirectoryPayload::from($patient))
                        ->values()
                        ->all(),
                ]);

                return to_route('patients.create')->withInput($request->except('confirm_duplicate'));
            }
        }

        $patient = $createPatient->handle(
            $attributes,
            $user instanceof User ? $user : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Patient registered.')]);

        return to_route('patients.show', $patient);
    }

    /**
     * Show the patient profile with demographics and order history.
     */
    public function show(Request $request, Patient $patient): Response
    {
        Gate::authorize('view', $patient);

        $user = $request->user();
        $canViewReports = $user instanceof User
            && $user->hasPermission(Permission::ReportsView);

        $orders = $patient->orders()
            ->with('invoice')
            ->latest()
            ->orderByDesc('id')
            ->limit(self::ORDER_HISTORY_LIMIT)
            ->get()
            ->map(static fn (Order $order): array => OrderHistoryPayload::from($order, $canViewReports))
            ->values()
            ->all();

        return Inertia::render('patients/show', [
            'patient' => PatientPayload::from($patient),
            'orders' => $orders,
            'orders_total' => $patient->orders()->count(),
            'can' => [
                'update' => $user instanceof User && $user->can('update', $patient),
                'create_order' => $user instanceof User && $user->can('create', Order::class),
            ],
        ]);
    }

    /**
     * Show the form for editing the given patient.
     */
    public function edit(Patient $patient): Response
    {
        Gate::authorize('update', $patient);

        return Inertia::render('patients/edit', [
            'patient' => PatientPayload::from($patient),
            'genders' => $this->genderOptions(),
        ]);
    }

    /**
     * Update the given patient.
     */
    public function update(
        UpdatePatientRequest $request,
        Patient $patient,
        UpdatePatient $updatePatient,
    ): RedirectResponse {
        $user = $request->user();

        $patient = $updatePatient->handle(
            $patient,
            $request->patientAttributes(),
            $user instanceof User ? $user : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Patient updated.')]);

        return to_route('patients.show', $patient);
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
