<?php

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-06-15 10:00:00'));
});

dataset('patient updaters', [
    'owner' => [UserRole::Owner, false],
    'doctor' => [UserRole::Doctor, false],
    'doctor with owner flag' => [UserRole::Doctor, true],
    'receptionist' => [UserRole::Receptionist, false],
]);

dataset('users without patient update permission', [
    'lab technician' => [UserRole::LabTechnician],
    'manager' => [UserRole::Manager],
]);

function patientUpdateUser(UserRole $role, bool $isOwner = false): User
{
    return User::factory()->create([
        'role' => $role,
        'is_owner' => $isOwner,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function patientUpdatePayload(array $overrides = []): array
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
function patientUpdatePatient(Tenant $tenant, array $attributes = []): Patient
{
    return TenantContext::run($tenant, fn (): Patient => Patient::factory()->create([
        'patient_code' => 'PAT-000001',
        'full_name' => 'Ahmad Wali',
        'phone' => '+93700000001',
        'gender' => 'male',
        'age_years' => 34,
        'date_of_birth' => '1992-04-15',
        'address' => 'Kabul, Afghanistan',
        'notes' => 'No known allergies',
        ...$attributes,
    ]));
}

test('permitted roles can open the edit form and update a patient', function (UserRole $role, bool $isOwner) {
    $user = patientUpdateUser($role, $isOwner);
    $tenant = $user->tenant;
    $otherTenant = Tenant::factory()->create();
    $patient = patientUpdatePatient($tenant);

    $this->actingAs($user)
        ->get(route('patients.edit', $patient))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('patients/edit')
            ->where('patient', [
                'id' => $patient->id,
                'patient_code' => 'PAT-000001',
                'full_name' => 'Ahmad Wali',
                'phone' => '+93700000001',
                'gender' => 'male',
                'gender_label' => 'Male',
                'age_years' => 34,
                'age_months' => null,
                'date_of_birth' => '1992-04-15',
                'address' => 'Kabul, Afghanistan',
                'notes' => 'No known allergies',
                'created_at' => $patient->created_at?->toIso8601String(),
            ])
            ->where('genders', [
                ['value' => 'male', 'label' => 'Male'],
                ['value' => 'female', 'label' => 'Female'],
            ])
        );

    $response = $this->actingAs($user)
        ->put(route('patients.update', $patient), patientUpdatePayload([
            'full_name' => '  Ahmad Wali Khan  ',
            'phone' => '070 000 0002',
            'gender' => 'female',
            'age_years' => 30,
            'date_of_birth' => '1996-04-15',
            'address' => 'Herat, Afghanistan',
            'notes' => 'Updated notes',
            'patient_code' => 'PAT-999999',
            'created_by' => $user->id,
            'tenant_id' => $otherTenant->id,
        ]));

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('patients.show', $patient))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Patient updated.',
        ]);

    $updated = TenantContext::run($tenant, fn (): Patient => Patient::query()->findOrFail($patient->id));

    expect($updated->patient_code)->toBe('PAT-000001')
        ->and($updated->tenant_id)->toBe($tenant->id)
        ->and($updated->created_by)->toBeNull()
        ->and($updated->full_name)->toBe('Ahmad Wali Khan')
        ->and($updated->phone)->toBe('+93700000002')
        ->and($updated->gender)->toBe('female')
        ->and($updated->age_years)->toBe(30)
        ->and($updated->date_of_birth?->toDateString())->toBe('1996-04-15')
        ->and($updated->address)->toBe('Herat, Afghanistan')
        ->and($updated->notes)->toBe('Updated notes');
})->with('patient updaters');

test('editing a patient after their birthday fills in and saves the current age', function () {
    $user = patientUpdateUser(UserRole::Receptionist);
    $tenant = $user->tenant;
    $patient = patientUpdatePatient($tenant);
    $patientWithoutDateOfBirth = patientUpdatePatient($tenant, [
        'patient_code' => 'PAT-000002',
        'phone' => '+93700000002',
        'date_of_birth' => null,
        'age_years' => 40,
    ]);

    $this->travelTo(Carbon::parse('2027-05-01 10:00:00'));

    $this->actingAs($user)
        ->get(route('patients.edit', $patient))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('patient.age_years', 35));

    $this->actingAs($user)
        ->get(route('patients.show', $patient))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('patient.age_years', 35));

    $this->actingAs($user)
        ->put(route('patients.update', $patient), patientUpdatePayload([
            'phone' => '+93700000001',
            'age_years' => 35,
            'notes' => 'Seen again after their birthday',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('patients.show', $patient));

    $this->actingAs($user)
        ->get(route('patients.edit', $patientWithoutDateOfBirth))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('patient.age_years', 40));

    TenantContext::run($tenant, function () use ($patient): void {
        $updated = Patient::query()->findOrFail($patient->id);

        expect($updated->age_years)->toBe(35)
            ->and($updated->notes)->toBe('Seen again after their birthday');
    });
});

test('patient update clears optional fields when they are blank', function () {
    $user = patientUpdateUser(UserRole::Doctor);
    $tenant = $user->tenant;
    $patient = patientUpdatePatient($tenant);

    $this->actingAs($user)
        ->put(route('patients.update', $patient), patientUpdatePayload([
            'date_of_birth' => '',
            'address' => '',
            'notes' => '',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('patients.show', $patient));

    $updated = TenantContext::run($tenant, fn (): Patient => Patient::query()->findOrFail($patient->id));

    expect($updated->date_of_birth)->toBeNull()
        ->and($updated->address)->toBeNull()
        ->and($updated->notes)->toBeNull();
});

test('patient update validation rejects invalid fields', function () {
    $user = patientUpdateUser(UserRole::Receptionist);
    $tenant = $user->tenant;
    $patient = patientUpdatePatient($tenant);

    $this->actingAs($user)
        ->from(route('patients.edit', $patient))
        ->put(route('patients.update', $patient), [])
        ->assertSessionHasErrors([
            'full_name' => 'The full name field is required.',
            'phone' => 'The phone field is required.',
            'gender' => 'The gender field is required.',
            'age_years' => 'The age field is required.',
        ])
        ->assertRedirect(route('patients.edit', $patient));

    $invalidPayloads = [
        'invalid phone' => [['phone' => 'not a phone number'], ['phone' => 'Enter a valid phone number, for example 070 000 0001 or +93 70 000 0001.']],
        'invalid gender' => [['gender' => 'other'], ['gender']],
        'age above 120' => [['age_years' => 121], ['age_years']],
        'future date of birth' => [['date_of_birth' => '2026-06-16'], ['date_of_birth']],
        'age does not match date of birth' => [['age_years' => 33], ['age_years' => 'The age does not match the date of birth, which gives 34 years.']],
        'address too long' => [['address' => str_repeat('a', 1001)], ['address']],
        'notes too long' => [['notes' => str_repeat('a', 2001)], ['notes']],
    ];

    foreach ($invalidPayloads as [$overrides, $errors]) {
        $this->actingAs($user)
            ->from(route('patients.edit', $patient))
            ->put(route('patients.update', $patient), patientUpdatePayload($overrides))
            ->assertSessionHasErrors($errors)
            ->assertRedirect(route('patients.edit', $patient));
    }

    TenantContext::run($tenant, function () use ($patient): void {
        $unchanged = Patient::query()->findOrFail($patient->id);

        expect($unchanged->full_name)->toBe('Ahmad Wali')
            ->and($unchanged->phone)->toBe('+93700000001')
            ->and($unchanged->gender)->toBe('male')
            ->and($unchanged->age_years)->toBe(34)
            ->and($unchanged->date_of_birth?->toDateString())->toBe('1992-04-15')
            ->and($unchanged->address)->toBe('Kabul, Afghanistan')
            ->and($unchanged->notes)->toBe('No known allergies')
            ->and(AuditLog::query()->count())->toBe(0);
    });
});

test('patient updates are recorded in the audit trail without contact details', function () {
    $user = patientUpdateUser(UserRole::Receptionist);
    $tenant = $user->tenant;
    $patient = patientUpdatePatient($tenant);

    $this->actingAs($user)
        ->put(route('patients.update', $patient), patientUpdatePayload([
            'full_name' => 'Ahmad Wali Khan',
            'phone' => '070 000 0002',
            'gender' => 'female',
            'age_years' => 30,
            'date_of_birth' => '1996-04-15',
            'address' => 'Herat, Afghanistan',
            'notes' => 'Updated notes',
        ]))
        ->assertSessionHasNoErrors();

    $log = TenantContext::run($tenant, fn (): AuditLog => AuditLog::query()->sole());

    expect($log->user_id)->toBe($user->id)
        ->and($log->event)->toBe('patient.updated')
        ->and($log->subject_type)->toBe('patient')
        ->and($log->subject_id)->toBe($patient->id)
        ->and($log->description)->toBe('Patient updated.')
        ->and($log->properties)->toBe([
            'patient_code' => 'PAT-000001',
            'changed_fields' => [
                'address',
                'age_years',
                'date_of_birth',
                'full_name',
                'gender',
                'notes',
                'phone',
            ],
        ]);
});

test('patient updates that change no fields do not add an audit entry', function () {
    $user = patientUpdateUser(UserRole::Doctor);
    $tenant = $user->tenant;
    $patient = patientUpdatePatient($tenant);

    $this->actingAs($user)
        ->put(route('patients.update', $patient), patientUpdatePayload())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('patients.show', $patient));

    TenantContext::run($tenant, function () use ($patient): void {
        expect(AuditLog::query()->count())->toBe(0)
            ->and(Patient::query()->findOrFail($patient->id)->full_name)->toBe('Ahmad Wali');
    });
});

test('roles without patients.update cannot open the edit form or update patients', function (UserRole $role) {
    $user = patientUpdateUser($role);
    $tenant = $user->tenant;
    $patient = patientUpdatePatient($tenant);

    $this->actingAs($user)
        ->get(route('patients.edit', $patient))
        ->assertForbidden();

    $this->actingAs($user)
        ->put(route('patients.update', $patient), patientUpdatePayload(['full_name' => 'Changed']))
        ->assertForbidden();

    TenantContext::run($tenant, function () use ($patient): void {
        expect(Patient::query()->findOrFail($patient->id)->full_name)->toBe('Ahmad Wali')
            ->and(AuditLog::query()->count())->toBe(0);
    });
})->with('users without patient update permission');

test('platform administrators cannot edit or update patients', function () {
    $admin = User::factory()->platformAdmin()->create();
    $tenant = Tenant::factory()->create();
    $patient = patientUpdatePatient($tenant);

    $this->actingAs($admin)
        ->get(route('patients.edit', $patient))
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('patients.update', $patient), patientUpdatePayload(['full_name' => 'Changed']))
        ->assertForbidden();

    TenantContext::run($tenant, function () use ($patient): void {
        expect(Patient::query()->findOrFail($patient->id)->full_name)->toBe('Ahmad Wali')
            ->and(AuditLog::query()->count())->toBe(0);
    });
});

test('tenants cannot edit or update another tenants patient', function () {
    $user = patientUpdateUser(UserRole::Doctor);
    $otherUser = patientUpdateUser(UserRole::Receptionist);
    $otherPatient = patientUpdatePatient($otherUser->tenant, ['full_name' => 'Other Patient']);

    $this->actingAs($user)
        ->get(route('patients.edit', $otherPatient))
        ->assertNotFound();

    $this->actingAs($user)
        ->put(route('patients.update', $otherPatient), patientUpdatePayload(['full_name' => 'Hijacked']))
        ->assertNotFound();

    TenantContext::run($otherUser->tenant, function () use ($otherPatient): void {
        expect(Patient::query()->findOrFail($otherPatient->id)->full_name)->toBe('Other Patient')
            ->and(AuditLog::query()->count())->toBe(0);
    });
});

test('guests are redirected to login from patient edit routes', function () {
    $tenant = Tenant::factory()->create();
    $patient = patientUpdatePatient($tenant);

    $this->get(route('patients.edit', $patient))->assertRedirect(route('login'));
    $this->put(route('patients.update', $patient), patientUpdatePayload(['full_name' => 'Changed']))
        ->assertRedirect(route('login'));

    TenantContext::run($tenant, function () use ($patient): void {
        expect(Patient::query()->findOrFail($patient->id)->full_name)->toBe('Ahmad Wali')
            ->and(AuditLog::query()->count())->toBe(0);
    });
});
