<?php

use App\Enums\UserRole;
use App\Models\LabTestComponent;
use App\Models\Order;
use App\Models\Patient;
use App\Models\ReferenceRange;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Catalog\ReferenceRangeResolver;
use App\Support\Patients\PatientAge;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-06-15 10:00:00'));
});

function patientAgeSnapshotUser(UserRole $role = UserRole::Doctor): User
{
    return User::factory()->create(['role' => $role]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function patientAgeSnapshotPayload(array $overrides = []): array
{
    return [
        'full_name' => 'Infant Patient',
        'phone' => '070 000 0001',
        'gender' => 'female',
        'age_years' => 0,
        'age_months' => 8,
        'date_of_birth' => '',
        'address' => 'Kabul, Afghanistan',
        'notes' => null,
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function patientAgeSnapshotPatient(Tenant $tenant, array $attributes = []): Patient
{
    return TenantContext::run($tenant, fn (): Patient => Patient::factory()->create([
        'patient_code' => 'PAT-000001',
        'full_name' => 'Infant Patient',
        'phone' => '+93700000001',
        'gender' => 'female',
        'age_years' => 0,
        'age_months' => 8,
        'date_of_birth' => null,
        ...$attributes,
    ]));
}

test('patients under one year can register with age in months instead of a date of birth', function () {
    $user = patientAgeSnapshotUser(UserRole::Receptionist);
    $tenant = $user->tenant;

    $this->actingAs($user)
        ->post(route('patients.store'), patientAgeSnapshotPayload())
        ->assertSessionHasNoErrors();

    $patient = TenantContext::run($tenant, fn (): Patient => Patient::query()->sole());

    expect($patient->age_years)->toBe(0)
        ->and($patient->age_months)->toBe(8)
        ->and($patient->date_of_birth)->toBeNull();

    $this->actingAs($user)
        ->get(route('patients.show', $patient))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('patient.age_years', 0)
            ->where('patient.age_months', 8)
        );
});

test('patients under one year need a date of birth or age in months', function () {
    $user = patientAgeSnapshotUser(UserRole::Receptionist);
    $tenant = $user->tenant;

    $this->actingAs($user)
        ->from(route('patients.create'))
        ->post(route('patients.store'), patientAgeSnapshotPayload([
            'age_months' => '',
        ]))
        ->assertSessionHasErrors([
            'age_months' => 'The age in months field is required.',
        ])
        ->assertRedirect(route('patients.create'));

    foreach ([
        'above eleven months' => ['age_months' => 12],
        'negative months' => ['age_months' => -1],
        'not a number' => ['age_months' => 'six'],
    ] as $overrides) {
        $this->actingAs($user)
            ->from(route('patients.create'))
            ->post(route('patients.store'), patientAgeSnapshotPayload($overrides))
            ->assertSessionHasErrors(['age_months'])
            ->assertRedirect(route('patients.create'));
    }

    $this->actingAs($user)
        ->from(route('patients.create'))
        ->post(route('patients.store'), patientAgeSnapshotPayload([
            'age_years' => 34,
            'age_months' => 8,
        ]))
        ->assertSessionHasErrors([
            'age_months' => 'The age in months field is only for patients under one year.',
        ])
        ->assertRedirect(route('patients.create'));

    TenantContext::run($tenant, function (): void {
        expect(Patient::query()->count())->toBe(0);
    });
});

test('date of birth takes precedence when an infant supplies both date of birth and age in months', function () {
    $user = patientAgeSnapshotUser(UserRole::Receptionist);
    $tenant = $user->tenant;

    $this->actingAs($user)
        ->post(route('patients.store'), patientAgeSnapshotPayload([
            'age_months' => 2,
            'date_of_birth' => '2025-09-15',
        ]))
        ->assertSessionHasNoErrors();

    $patient = TenantContext::run($tenant, fn (): Patient => Patient::query()->sole());

    expect($patient->date_of_birth?->toDateString())->toBe('2025-09-15')
        ->and($patient->age_months)->toBeNull()
        ->and(PatientAge::months($patient, Carbon::parse('2026-06-15')))->toBe(9);
});

test('editing an infant without a date of birth keeps and updates age in months', function () {
    $user = patientAgeSnapshotUser(UserRole::Receptionist);
    $tenant = $user->tenant;
    $patient = patientAgeSnapshotPatient($tenant, ['age_months' => 4]);

    $this->actingAs($user)
        ->get(route('patients.edit', $patient))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('patient.age_years', 0)
            ->where('patient.age_months', 4)
        );

    $this->actingAs($user)
        ->put(route('patients.update', $patient), patientAgeSnapshotPayload([
            'phone' => '+93700000001',
            'age_months' => 9,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('patients.show', $patient));

    TenantContext::run($tenant, function () use ($patient): void {
        $updated = Patient::query()->findOrFail($patient->id);

        expect($updated->age_years)->toBe(0)
            ->and($updated->age_months)->toBe(9);
    });
});

test('order creation snapshots the patient age and gender and later patient edits do not change them', function () {
    $user = patientAgeSnapshotUser(UserRole::Doctor);
    $tenant = $user->tenant;
    $patient = patientAgeSnapshotPatient($tenant);

    $component = TenantContext::run($tenant, function (): LabTestComponent {
        $component = LabTestComponent::factory()->create();
        $ranges = [
            ['id' => 1, 'gender' => 'female', 'age_min_months' => 0, 'age_max_months' => 12],
            ['id' => 2, 'gender' => 'male', 'age_min_months' => 0, 'age_max_months' => 12],
            ['id' => 3, 'gender' => 'female', 'age_min_months' => 13, 'age_max_months' => null],
            ['id' => 4, 'gender' => 'male', 'age_min_months' => 13, 'age_max_months' => null],
        ];

        foreach ($ranges as $range) {
            ReferenceRange::factory()->create([
                'lab_test_component_id' => $component->id,
                'gender' => $range['gender'],
                'age_min_months' => $range['age_min_months'],
                'age_max_months' => $range['age_max_months'],
            ]);
        }

        return $component;
    });

    $order = TenantContext::run(
        $tenant,
        fn (): Order => Order::factory()->completed()->create(['patient_id' => $patient->id]),
    );

    expect($order->patient_age_months)->toBe(8)
        ->and($order->patient_gender)->toBe('female')
        ->and($order->patientAgeLabel())->toBe('8 months');

    $resolver = app(ReferenceRangeResolver::class);

    $resolvedRangeId = TenantContext::run(
        $tenant,
        fn (): ?int => $resolver->resolveForOrder($component, $order)?->getKey(),
    );

    expect($resolvedRangeId)->toBe(1);

    $this->actingAs($user)
        ->put(route('patients.update', $patient), patientAgeSnapshotPayload([
            'phone' => '+93700000001',
            'gender' => 'male',
            'age_years' => 34,
            'age_months' => '',
            'date_of_birth' => '',
        ]))
        ->assertSessionHasNoErrors();

    $storedOrder = TenantContext::run($tenant, fn (): Order => Order::query()->findOrFail($order->id));
    $updatedPatient = TenantContext::run($tenant, fn (): Patient => Patient::query()->findOrFail($patient->id));

    expect($storedOrder->patient_age_months)->toBe(8)
        ->and($storedOrder->patient_gender)->toBe('female')
        ->and($updatedPatient->age_years)->toBe(34)
        ->and($updatedPatient->age_months)->toBeNull()
        ->and($updatedPatient->gender)->toBe('male')
        ->and(TenantContext::run(
            $tenant,
            fn (): ?int => $resolver->resolveForOrder($component, $storedOrder)?->getKey(),
        ))->toBe(1);

    $newOrder = TenantContext::run(
        $tenant,
        fn (): Order => Order::factory()->create(['patient_id' => $patient->id]),
    );

    expect($newOrder->patient_age_months)->toBe(408)
        ->and($newOrder->patient_gender)->toBe('male')
        ->and($newOrder->patientAgeLabel())->toBe('34 years')
        ->and(TenantContext::run(
            $tenant,
            fn (): ?int => $resolver->resolveForOrder($component, $newOrder)?->getKey(),
        ))->toBe(4);

    $this->actingAs($user)
        ->get(route('orders.report', $storedOrder))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('placeholder')
            ->where('patient_age', '8 months')
        );
});

test('order snapshot uses the order date for the patient age', function () {
    $tenant = Tenant::factory()->create();
    $patient = patientAgeSnapshotPatient($tenant, [
        'age_months' => null,
        'date_of_birth' => '2025-06-15',
    ]);

    $this->travelTo(Carbon::parse('2026-06-14 09:00:00'));

    $order = TenantContext::run(
        $tenant,
        fn (): Order => Order::factory()->create(['patient_id' => $patient->id]),
    );

    $this->travelTo(Carbon::parse('2026-06-16 09:00:00'));

    $storedOrder = TenantContext::run($tenant, fn (): Order => Order::query()->findOrFail($order->id));

    expect($storedOrder->patient_age_months)->toBe(11)
        ->and($storedOrder->patientAgeLabel())->toBe('11 months')
        ->and(PatientAge::months($patient, Carbon::parse('2026-06-16')))->toBe(12);
});
