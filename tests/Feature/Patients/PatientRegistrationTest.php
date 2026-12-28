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

dataset('patient registrars', [
    'owner' => [UserRole::Owner, false],
    'doctor' => [UserRole::Doctor, false],
    'doctor with owner flag' => [UserRole::Doctor, true],
    'receptionist' => [UserRole::Receptionist, false],
]);

dataset('users without patient registration permission', [
    'lab technician' => [UserRole::LabTechnician],
    'manager' => [UserRole::Manager],
]);

function patientRegistrationUser(UserRole $role, bool $isOwner = false): User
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
function patientRegistrationPayload(array $overrides = []): array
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

test('permitted roles can open the registration form and register a patient', function (UserRole $role, bool $isOwner) {
    $user = patientRegistrationUser($role, $isOwner);
    $tenant = $user->tenant;
    $otherTenant = Tenant::factory()->create();

    $this->actingAs($user)
        ->get(route('patients.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('patients/create')
            ->where('genders', [
                ['value' => 'male', 'label' => 'Male'],
                ['value' => 'female', 'label' => 'Female'],
            ])
        );

    $response = $this->actingAs($user)
        ->post(route('patients.store'), patientRegistrationPayload([
            'phone' => ' 070 000 0001 ',
            'patient_code' => 'PAT-999999',
            'created_by' => 999_999,
            'tenant_id' => $otherTenant->id,
        ]));

    $response->assertSessionHasNoErrors();

    $patient = TenantContext::run($tenant, fn () => Patient::query()->sole());

    $response->assertRedirect(route('patients.show', $patient))
        ->assertSessionHas('inertia.flash_data.toast', [
            'type' => 'success',
            'message' => 'Patient registered.',
        ]);

    expect($patient->tenant_id)->toBe($tenant->id)
        ->and($patient->patient_code)->toBe('PAT-000001')
        ->and($patient->full_name)->toBe('Ahmad Wali')
        ->and($patient->phone)->toBe('+93700000001')
        ->and($patient->gender)->toBe('male')
        ->and($patient->age_years)->toBe(34)
        ->and($patient->date_of_birth?->toDateString())->toBe('1992-04-15')
        ->and($patient->address)->toBe('Kabul, Afghanistan')
        ->and($patient->notes)->toBe('No known allergies')
        ->and($patient->created_by)->toBe($user->id);

    $this->actingAs($user)
        ->get(route('patients.show', $patient))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('patients/show')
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
        );
})->with('patient registrars');

test('patient codes increment within a tenant and start again for another tenant', function () {
    $user = patientRegistrationUser(UserRole::Receptionist);
    $tenant = $user->tenant;
    $otherUser = patientRegistrationUser(UserRole::Doctor);
    $otherTenant = $otherUser->tenant;

    for ($attempt = 0; $attempt < 2; $attempt++) {
        $this->actingAs($user)
            ->post(route('patients.store'), patientRegistrationPayload([
                'confirm_duplicate' => $attempt === 1,
            ]))
            ->assertSessionHasNoErrors();
    }

    $this->actingAs($otherUser)
        ->post(route('patients.store'), patientRegistrationPayload([
            'phone' => '+93 70 000 0009',
        ]))
        ->assertSessionHasNoErrors();

    $codesForTenant = TenantContext::run(
        $tenant,
        fn () => Patient::query()->orderBy('id')->pluck('patient_code')->all(),
    );
    $codesForOtherTenant = TenantContext::run(
        $otherTenant,
        fn () => Patient::query()->orderBy('id')->pluck('patient_code')->all(),
    );

    expect($codesForTenant)->toBe(['PAT-000001', 'PAT-000002'])
        ->and($codesForOtherTenant)->toBe(['PAT-000001']);
});

test('patient registration accepts boundary ages and omits blank optional fields', function () {
    $user = patientRegistrationUser(UserRole::Doctor);
    $tenant = $user->tenant;

    $this->actingAs($user)
        ->post(route('patients.store'), [
            'full_name' => '  Zarghuna  ',
            'phone' => '+93 70 000 0001',
            'gender' => 'female',
            'age_years' => 0,
            'age_months' => 6,
            'date_of_birth' => '',
            'address' => '',
            'notes' => '',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('patients.store'), [
            'full_name' => 'Muhammad Omar',
            'phone' => '0093 70 000 0002',
            'gender' => 'male',
            'age_years' => 120,
        ])
        ->assertSessionHasNoErrors();

    $patients = TenantContext::run($tenant, fn () => Patient::query()->orderBy('id')->get());

    expect($patients)->toHaveCount(2)
        ->and($patients[0]->patient_code)->toBe('PAT-000001')
        ->and($patients[0]->full_name)->toBe('Zarghuna')
        ->and($patients[0]->phone)->toBe('+93700000001')
        ->and($patients[0]->age_years)->toBe(0)
        ->and($patients[0]->age_months)->toBe(6)
        ->and($patients[0]->date_of_birth)->toBeNull()
        ->and($patients[0]->address)->toBeNull()
        ->and($patients[0]->notes)->toBeNull()
        ->and($patients[1]->patient_code)->toBe('PAT-000002')
        ->and($patients[1]->phone)->toBe('+93700000002')
        ->and($patients[1]->age_years)->toBe(120)
        ->and($patients[1]->date_of_birth)->toBeNull()
        ->and($patients[1]->address)->toBeNull()
        ->and($patients[1]->notes)->toBeNull();
});

test('patient registration accepts an age that matches the date of birth around birthdays and the 120 year limit', function () {
    $user = patientRegistrationUser(UserRole::Receptionist);
    $tenant = $user->tenant;

    foreach ([
        ['1992-06-15', 34],
        ['1992-06-16', 33],
        ['2026-06-15', 0],
        ['1906-06-16', 119],
        ['1905-06-16', 120],
    ] as [$dateOfBirth, $age]) {
        $this->actingAs($user)
            ->post(route('patients.store'), patientRegistrationPayload([
                'date_of_birth' => $dateOfBirth,
                'age_years' => $age,
                'confirm_duplicate' => true,
            ]))
            ->assertSessionHasNoErrors();
    }

    $patients = TenantContext::run($tenant, fn () => Patient::query()->orderBy('id')->get());

    expect($patients->map(fn (Patient $patient): array => [
        $patient->date_of_birth?->toDateString(),
        $patient->age_years,
    ])->all())->toBe([
        ['1992-06-15', 34],
        ['1992-06-16', 33],
        ['2026-06-15', 0],
        ['1906-06-16', 119],
        ['1905-06-16', 120],
    ]);
});

test('patient registration validation rejects invalid fields', function () {
    $user = patientRegistrationUser(UserRole::Receptionist);

    $invalidPayloads = [
        'empty full name' => [['full_name' => ''], ['full_name']],
        'non-string full name' => [['full_name' => ['Ahmad Wali']], ['full_name']],
        'full name too long' => [['full_name' => str_repeat('a', 256)], ['full_name']],
        'empty phone' => [['phone' => ''], ['phone']],
        'non-string phone' => [['phone' => ['0700000001']], ['phone']],
        'invalid phone text' => [['phone' => 'not a phone number'], ['phone']],
        'short phone' => [['phone' => '0700000'], ['phone']],
        'Afghan country code with too few digits' => [['phone' => '+9312345678'], ['phone']],
        'Afghan country code with too many digits' => [['phone' => '+93 70 000 00012'], ['phone']],
        'empty gender' => [['gender' => ''], ['gender']],
        'invalid gender' => [['gender' => 'other'], ['gender']],
        'non-string gender' => [['gender' => ['male']], ['gender']],
        'empty age' => [['age_years' => ''], ['age_years']],
        'negative age' => [['age_years' => -1], ['age_years']],
        'age above 120' => [['age_years' => 121], ['age_years']],
        'non-integer age' => [['age_years' => 'thirty'], ['age_years']],
        'decimal age' => [['age_years' => 34.5], ['age_years']],
        'invalid date of birth' => [['date_of_birth' => 'not-a-date'], ['date_of_birth']],
        'relative date of birth' => [['date_of_birth' => 'yesterday'], ['date_of_birth']],
        'non-ISO date of birth' => [['date_of_birth' => '04/15/1992'], ['date_of_birth']],
        'impossible date of birth' => [['date_of_birth' => '1992-02-30'], ['date_of_birth']],
        'date of birth more than 120 years ago' => [['date_of_birth' => '1905-06-15', 'age_years' => 120], ['date_of_birth']],
        'age older than date of birth' => [['age_years' => 35], ['age_years']],
        'age younger than date of birth' => [['age_years' => 33], ['age_years']],
        'future date of birth' => [['date_of_birth' => now()->addDay()->toDateString()], ['date_of_birth']],
        'non-string date of birth' => [['date_of_birth' => ['1992-04-15']], ['date_of_birth']],
        'address too long' => [['address' => str_repeat('a', 1001)], ['address']],
        'non-string address' => [['address' => ['Kabul']], ['address']],
        'notes too long' => [['notes' => str_repeat('a', 2001)], ['notes']],
        'non-string notes' => [['notes' => ['No known allergies']], ['notes']],
    ];

    foreach ($invalidPayloads as [$overrides, $errors]) {
        $this->actingAs($user)
            ->from(route('patients.create'))
            ->post(route('patients.store'), patientRegistrationPayload($overrides))
            ->assertSessionHasErrors($errors)
            ->assertRedirect(route('patients.create'));
    }

    TenantContext::run($user->tenant, function (): void {
        expect(Patient::query()->count())->toBe(0)
            ->and(AuditLog::query()->count())->toBe(0);
    });
});

test('patient registration validation messages name the patient fields', function () {
    $user = patientRegistrationUser(UserRole::Doctor);

    $this->actingAs($user)
        ->post(route('patients.store'), [])
        ->assertSessionHasErrors([
            'full_name' => 'The full name field is required.',
            'phone' => 'The phone field is required.',
            'gender' => 'The gender field is required.',
            'age_years' => 'The age field is required.',
        ]);

    foreach (['not-a-phone', str_repeat('0', 40)] as $phone) {
        $this->actingAs($user)
            ->post(route('patients.store'), patientRegistrationPayload([
                'phone' => $phone,
            ]))
            ->assertSessionHasErrors([
                'phone' => 'Enter a valid phone number, for example 070 000 0001 or +93 70 000 0001.',
            ]);
    }

    $this->actingAs($user)
        ->post(route('patients.store'), patientRegistrationPayload([
            'date_of_birth' => '1992-06-16',
        ]))
        ->assertSessionHasErrors([
            'age_years' => 'The age does not match the date of birth, which gives 33 years.',
        ]);

    $this->actingAs($user)
        ->post(route('patients.store'), patientRegistrationPayload([
            'date_of_birth' => '2025-06-15',
            'age_years' => 0,
        ]))
        ->assertSessionHasErrors([
            'age_years' => 'The age does not match the date of birth, which gives 1 year.',
        ]);

    $this->actingAs($user)
        ->post(route('patients.store'), patientRegistrationPayload([
            'date_of_birth' => '1905-06-15',
            'age_years' => 120,
        ]))
        ->assertSessionHasErrors([
            'date_of_birth' => 'The date of birth cannot be more than 120 years ago.',
        ]);

    $this->actingAs($user)
        ->post(route('patients.store'), patientRegistrationPayload([
            'date_of_birth' => '15/04/1992',
        ]))
        ->assertSessionHasErrors([
            'date_of_birth' => 'The date of birth must be a valid date.',
        ]);
});

test('patient registration is recorded in the audit trail', function () {
    $user = patientRegistrationUser(UserRole::Receptionist);
    $tenant = $user->tenant;

    $this->actingAs($user)
        ->post(route('patients.store'), patientRegistrationPayload())
        ->assertSessionHasNoErrors();

    $patient = TenantContext::run($tenant, fn () => Patient::query()->sole());
    $log = TenantContext::run($tenant, fn () => AuditLog::query()->sole());

    expect($log->user_id)->toBe($user->id)
        ->and($log->event)->toBe('patient.created')
        ->and($log->subject_type)->toBe('patient')
        ->and($log->subject_id)->toBe($patient->id)
        ->and($log->description)->toBe('Patient registered.')
        ->and($log->properties)->toBe([
            'patient_code' => 'PAT-000001',
            'gender' => 'male',
            'age_years' => 34,
        ]);
});

test('staff with patient access see the patient directory page', function (UserRole $role) {
    $user = patientRegistrationUser($role);

    $this->actingAs($user)
        ->get(route('patients.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('patients/index'));
})->with([
    'owner' => [UserRole::Owner],
    'manager' => [UserRole::Manager],
    'doctor' => [UserRole::Doctor],
    'receptionist' => [UserRole::Receptionist],
    'lab technician' => [UserRole::LabTechnician],
]);

test('roles without patient registration permission cannot create or store patients', function (UserRole $role) {
    $user = patientRegistrationUser($role);
    $tenant = $user->tenant;
    $patient = TenantContext::run($tenant, fn () => Patient::factory()->create());

    $this->actingAs($user)
        ->get(route('patients.create'))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('patients.store'), patientRegistrationPayload())
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('patients.show', $patient))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('patients/show'));

    TenantContext::run($tenant, function (): void {
        expect(Patient::query()->count())->toBe(1)
            ->and(AuditLog::query()->count())->toBe(0);
    });
})->with('users without patient registration permission');

test('platform administrators are forbidden from patient registration and profile routes', function () {
    $admin = User::factory()->platformAdmin()->create();
    $tenant = Tenant::factory()->create();
    $patient = TenantContext::run($tenant, fn () => Patient::factory()->create());
    $originalName = $patient->full_name;

    $this->actingAs($admin)
        ->get(route('patients.create'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->post(route('patients.store'), patientRegistrationPayload())
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('patients.show', $patient))
        ->assertForbidden();

    TenantContext::run($tenant, function () use ($patient, $originalName): void {
        expect(Patient::query()->count())->toBe(1)
            ->and($patient->fresh()->full_name)->toBe($originalName)
            ->and(AuditLog::query()->count())->toBe(0);
    });
});

test('tenants cannot view another tenants patient profile', function () {
    $user = patientRegistrationUser(UserRole::Doctor);
    $otherUser = patientRegistrationUser(UserRole::Receptionist);
    $otherPatient = TenantContext::run($otherUser->tenant, fn () => Patient::factory()->create());

    $this->actingAs($user)
        ->get(route('patients.show', $otherPatient))
        ->assertNotFound();
});

test('guests are redirected to login from patient registration routes', function () {
    $tenant = Tenant::factory()->create();
    $patient = TenantContext::run($tenant, fn () => Patient::factory()->create());

    $this->get(route('patients.index'))->assertRedirect(route('login'));
    $this->get(route('patients.create'))->assertRedirect(route('login'));
    $this->post(route('patients.store'), patientRegistrationPayload())
        ->assertRedirect(route('login'));
    $this->get(route('patients.show', $patient))->assertRedirect(route('login'));

    TenantContext::run($tenant, function (): void {
        expect(Patient::query()->count())->toBe(1);
    });
});
