<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-06-15 10:00:00'));
});

function patientDuplicateUser(UserRole $role = UserRole::Receptionist): User
{
    return User::factory()->create(['role' => $role]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function patientDuplicatePayload(array $overrides = []): array
{
    return [
        'full_name' => 'Ahmad Wali',
        'phone' => '070 000 0001',
        'gender' => 'male',
        'age_years' => 34,
        'date_of_birth' => '1992-04-15',
        'address' => 'Kabul, Afghanistan',
        'notes' => 'No known allergies',
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function patientDuplicatePatient(Tenant $tenant, array $attributes = []): Patient
{
    return TenantContext::run($tenant, fn (): Patient => Patient::factory()->create($attributes));
}

test('matching phone numbers on registration show up to five existing patients with links', function () {
    $user = patientDuplicateUser();
    $tenant = $user->tenant;
    $otherTenant = Tenant::factory()->create();
    $matchingPatients = [];

    foreach (range(1, 6) as $number) {
        $matchingPatients[$number] = patientDuplicatePatient($tenant, [
            'patient_code' => sprintf('PAT-%06d', $number),
            'full_name' => sprintf('Matching Patient %d', $number),
            'phone' => '+93700000001',
            'gender' => $number % 2 === 0 ? 'female' : 'male',
            'age_years' => 20 + $number,
        ]);
    }

    $latestOrder = TenantContext::run($tenant, fn (): Order => Order::factory()->create([
        'patient_id' => $matchingPatients[6]->id,
    ]));

    patientDuplicatePatient($tenant, [
        'patient_code' => 'PAT-000007',
        'full_name' => 'Different Phone Patient',
        'phone' => '+93700000002',
    ]);

    patientDuplicatePatient($otherTenant, [
        'patient_code' => 'PAT-000001',
        'full_name' => 'Other Tenant Patient',
        'phone' => '+93700000001',
    ]);

    $response = $this->actingAs($user)
        ->post(route('patients.store'), patientDuplicatePayload());

    $response->assertRedirect(route('patients.create'))
        ->assertSessionHasNoErrors()
        ->assertSessionHasInput('full_name', 'Ahmad Wali')
        ->assertSessionHasInput('phone', '+93700000001')
        ->assertSessionHas('inertia.flash_data.duplicate_warning', function (array $warning) use ($matchingPatients, $latestOrder): bool {
            return $warning['phone'] === '+93700000001'
                && count($warning['patients']) === 5
                && array_column($warning['patients'], 'id') === [
                    $matchingPatients[6]->id,
                    $matchingPatients[5]->id,
                    $matchingPatients[4]->id,
                    $matchingPatients[3]->id,
                    $matchingPatients[2]->id,
                ]
                && $warning['patients'][0] === [
                    'id' => $matchingPatients[6]->id,
                    'patient_code' => 'PAT-000006',
                    'full_name' => 'Matching Patient 6',
                    'phone' => '+93700000001',
                    'gender' => 'female',
                    'gender_label' => 'Female',
                    'age_years' => 26,
                    'last_visit_at' => $latestOrder->created_at?->toIso8601String(),
                ];
        });

    $this->actingAs($user)
        ->get(route('patients.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('patients/create')
            ->hasFlash('duplicate_warning')
        );

    TenantContext::run($tenant, function (): void {
        expect(Patient::query()->count())->toBe(7)
            ->and(AuditLog::query()->count())->toBe(0);
    });
});

test('the user can continue registering a new patient after the duplicate warning', function () {
    $user = patientDuplicateUser();
    $tenant = $user->tenant;

    patientDuplicatePatient($tenant, [
        'patient_code' => 'PAT-000099',
        'full_name' => 'Existing Patient',
        'phone' => '+93700000001',
    ]);

    $this->actingAs($user)
        ->post(route('patients.store'), patientDuplicatePayload([
            'confirm_duplicate' => false,
        ]))
        ->assertRedirect(route('patients.create'))
        ->assertSessionHas('inertia.flash_data.duplicate_warning');

    $this->actingAs($user)
        ->get(route('patients.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('patients/create')
            ->hasFlash('duplicate_warning')
        );

    TenantContext::run($tenant, function (): void {
        expect(Patient::query()->count())->toBe(1)
            ->and(AuditLog::query()->count())->toBe(0);
    });

    $response = $this->actingAs($user)
        ->post(route('patients.store'), patientDuplicatePayload([
            'confirm_duplicate' => true,
        ]));

    $response->assertSessionHasNoErrors();

    $patient = TenantContext::run(
        $tenant,
        fn (): Patient => Patient::query()->where('full_name', 'Ahmad Wali')->sole(),
    );

    $response->assertRedirect(route('patients.show', $patient))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Patient registered.',
        ]);

    TenantContext::run($tenant, function () use ($patient): void {
        $stored = Patient::query()->findOrFail($patient->id);
        $log = AuditLog::query()->sole();

        expect(Patient::query()->count())->toBe(2)
            ->and($stored->patient_code)->toBe('PAT-000001')
            ->and($stored->phone)->toBe('+93700000001')
            ->and($stored->tenant_id)->toBe($patient->tenant_id)
            ->and($log->event)->toBe('patient.created')
            ->and($log->subject_id)->toBe($stored->id)
            ->and($log->properties)->toBe([
                'patient_code' => 'PAT-000001',
                'gender' => 'male',
                'age_years' => 34,
            ]);
    });
});

test('patients in another tenant or with a different phone do not trigger the duplicate warning', function () {
    $user = patientDuplicateUser(UserRole::Doctor);
    $tenant = $user->tenant;
    $otherTenant = Tenant::factory()->create();

    patientDuplicatePatient($tenant, [
        'patient_code' => 'PAT-000010',
        'full_name' => 'Different Phone Patient',
        'phone' => '+93700000002',
    ]);
    patientDuplicatePatient($otherTenant, [
        'patient_code' => 'PAT-000001',
        'full_name' => 'Other Tenant Patient',
        'phone' => '+93700000001',
    ]);

    $response = $this->actingAs($user)
        ->post(route('patients.store'), patientDuplicatePayload());

    $response->assertSessionHasNoErrors()
        ->assertSessionMissing('inertia.flash_data.duplicate_warning');

    $patient = TenantContext::run(
        $tenant,
        fn (): Patient => Patient::query()->where('full_name', 'Ahmad Wali')->sole(),
    );

    $response->assertRedirect(route('patients.show', $patient))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Patient registered.',
        ]);

    TenantContext::run($tenant, function () use ($patient): void {
        expect(Patient::query()->count())->toBe(2)
            ->and($patient->phone)->toBe('+93700000001')
            ->and($patient->patient_code)->toBe('PAT-000001')
            ->and(AuditLog::query()->count())->toBe(1);
    });

    TenantContext::run($otherTenant, function (): void {
        expect(Patient::query()->count())->toBe(1);
    });
});

test('the duplicate confirmation flag must be a boolean', function () {
    $user = patientDuplicateUser();
    $tenant = $user->tenant;

    patientDuplicatePatient($tenant, [
        'full_name' => 'Existing Patient',
        'phone' => '+93700000001',
    ]);

    $this->actingAs($user)
        ->from(route('patients.create'))
        ->post(route('patients.store'), patientDuplicatePayload([
            'confirm_duplicate' => 'yes',
        ]))
        ->assertSessionHasErrors(['confirm_duplicate'])
        ->assertRedirect(route('patients.create'));

    TenantContext::run($tenant, function (): void {
        expect(Patient::query()->count())->toBe(1)
            ->and(AuditLog::query()->count())->toBe(0);
    });
});

test('continuing past a duplicate warning still requires patient registration permission', function () {
    $user = patientDuplicateUser(UserRole::LabTechnician);
    $tenant = $user->tenant;

    patientDuplicatePatient($tenant, [
        'full_name' => 'Existing Patient',
        'phone' => '+93700000001',
    ]);

    $this->actingAs($user)
        ->post(route('patients.store'), patientDuplicatePayload([
            'confirm_duplicate' => true,
        ]))
        ->assertForbidden();

    TenantContext::run($tenant, function (): void {
        expect(Patient::query()->count())->toBe(1)
            ->and(AuditLog::query()->count())->toBe(0);
    });
});
