<?php

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function patientDirectoryUser(UserRole $role): User
{
    return User::factory()->create(['role' => $role]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function patientDirectoryPatient(Tenant $tenant, array $attributes = [], ?Carbon $createdAt = null): Patient
{
    return TenantContext::run($tenant, function () use ($attributes, $createdAt): Patient {
        $patient = Patient::factory()->create($attributes);

        if ($createdAt !== null) {
            $patient->forceFill(['created_at' => $createdAt])->saveQuietly();
        }

        return $patient;
    });
}

function patientDirectoryOrder(Tenant $tenant, Patient $patient, string $createdAt): Order
{
    return TenantContext::run($tenant, function () use ($patient, $createdAt): Order {
        $order = Order::factory()->create(['patient_id' => $patient->id]);
        $order->forceFill(['created_at' => Carbon::parse($createdAt)])->saveQuietly();

        return $order;
    });
}

test('patient directory lists the tenant patients newest first with payload and gender options', function () {
    $user = patientDirectoryUser(UserRole::Receptionist);
    $tenant = $user->tenant;
    $otherTenant = Tenant::factory()->create();

    $olderPatient = patientDirectoryPatient($tenant, [
        'patient_code' => 'PAT-000001',
        'full_name' => 'Ahmad Wali',
        'phone' => '+93700000001',
        'gender' => 'male',
        'age_years' => 34,
    ], Carbon::parse('2026-06-01 08:30:00'));

    $newerPatient = patientDirectoryPatient($tenant, [
        'patient_code' => 'PAT-000002',
        'full_name' => 'Zarghuna Ahmadi',
        'phone' => null,
        'gender' => 'female',
        'age_years' => 28,
    ], Carbon::parse('2026-06-10 10:00:00'));

    patientDirectoryOrder($tenant, $newerPatient, '2026-06-05 09:00:00');
    $latestOrder = patientDirectoryOrder($tenant, $newerPatient, '2026-06-12 14:45:00');
    patientDirectoryOrder($tenant, $newerPatient, '2026-06-07 11:00:00');

    patientDirectoryPatient($otherTenant, [
        'patient_code' => 'PAT-000001',
        'full_name' => 'Other Tenant Patient',
        'gender' => 'male',
        'age_years' => 50,
    ], Carbon::parse('2026-06-20 12:00:00'));

    $this->actingAs($user)
        ->get(route('patients.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('patients/index')
            ->has('patients.data', 2)
            ->where('patients.data.0', [
                'id' => $newerPatient->id,
                'patient_code' => 'PAT-000002',
                'full_name' => 'Zarghuna Ahmadi',
                'phone' => null,
                'gender' => 'female',
                'gender_label' => 'Female',
                'age_years' => 28,
                'last_visit_at' => $latestOrder->created_at?->toIso8601String(),
            ])
            ->where('patients.data.1', [
                'id' => $olderPatient->id,
                'patient_code' => 'PAT-000001',
                'full_name' => 'Ahmad Wali',
                'phone' => '+93700000001',
                'gender' => 'male',
                'gender_label' => 'Male',
                'age_years' => 34,
                'last_visit_at' => null,
            ])
            ->where('patients.total', 2)
            ->where('patients.per_page', 20)
            ->where('patients.current_page', 1)
            ->where('patients.last_page', 1)
            ->where('genders', [
                ['value' => 'male', 'label' => 'Male'],
                ['value' => 'female', 'label' => 'Female'],
            ])
            ->where('filters', [
                'search' => '',
                'gender' => '',
            ])
        );
});

test('patient directory searches names, patient codes, and phone numbers case-insensitively', function () {
    $user = patientDirectoryUser(UserRole::Manager);
    $tenant = $user->tenant;
    $otherTenant = Tenant::factory()->create();

    $ahmad = patientDirectoryPatient($tenant, [
        'patient_code' => 'PAT-000001',
        'full_name' => 'Ahmad Wali',
        'phone' => '+93700111222',
        'gender' => 'male',
    ]);
    $zarghuna = patientDirectoryPatient($tenant, [
        'patient_code' => 'PAT-000002',
        'full_name' => 'Zarghuna Noori',
        'phone' => '+93700999888',
        'gender' => 'female',
    ]);
    patientDirectoryPatient($otherTenant, [
        'patient_code' => 'PAT-000001',
        'full_name' => 'Ahmad Other Tenant',
        'phone' => '+93700111222',
        'gender' => 'male',
    ]);

    $this->actingAs($user)
        ->get(route('patients.index', ['search' => '  AHMAD  ']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.id', $ahmad->id)
            ->where('filters.search', 'AHMAD')
        );

    $this->actingAs($user)
        ->get(route('patients.index', ['search' => 'pat-000002']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.id', $zarghuna->id)
            ->where('filters.search', 'pat-000002')
        );

    $this->actingAs($user)
        ->get(route('patients.index', ['search' => '999888']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.id', $zarghuna->id)
        );

    $this->actingAs($user)
        ->get(route('patients.index', ['search' => '070 099 9888']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.id', $zarghuna->id)
        );
});

test('patient directory finds phone numbers from full or partial local and international input', function (string $search, array $expectedPhones) {
    $user = patientDirectoryUser(UserRole::Receptionist);
    $tenant = $user->tenant;

    foreach (['+93700999888', '+93799123456', '+14155550123'] as $number => $phone) {
        patientDirectoryPatient($tenant, [
            'full_name' => 'Patient '.chr(65 + $number),
            'patient_code' => sprintf('PAT-%06d', $number + 1),
            'phone' => $phone,
        ]);
    }

    $this->actingAs($user)
        ->get(route('patients.index', ['search' => $search]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('patients.data', fn ($patients): bool => collect($patients)->pluck('phone')->sort()->values()->all() === $expectedPhones)
        );
})->with([
    'partial local number' => ['0700999', ['+93700999888']],
    'partial local number with spaces' => ['070 099', ['+93700999888']],
    'local mobile prefix' => ['07', ['+93700999888', '+93799123456']],
    'partial international number' => ['+93 70 099', ['+93700999888']],
    'partial international number with trunk zero' => ['+93 (0) 79', ['+93799123456']],
    'partial double zero number' => ['0093 70', ['+93700999888']],
    'other country prefix' => ['+1 415', ['+14155550123']],
    'digits inside the number with separators' => ['999 888', ['+93700999888']],
    'local prefix matches only from the start' => ['0999', []],
]);

test('patient directory ignores a malformed search and caps the search length', function () {
    $user = patientDirectoryUser(UserRole::Receptionist);
    $tenant = $user->tenant;

    patientDirectoryPatient($tenant, ['full_name' => 'Ahmad Wali']);
    patientDirectoryPatient($tenant, ['full_name' => 'Zarghuna Noori']);

    $this->actingAs($user)
        ->get(route('patients.index').'?search[]=Ahmad')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 2)
            ->where('filters.search', '')
        );

    $this->actingAs($user)
        ->get(route('patients.index', ['search' => 'Ahmad'.str_repeat(' ', 95).'ignored text']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.full_name', 'Ahmad Wali')
            ->where('filters.search', 'Ahmad')
        );

    $longSearch = str_repeat('a', 150);

    $this->actingAs($user)
        ->get(route('patients.index', ['search' => $longSearch]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.search', str_repeat('a', 100))
        );
});

test('patient directory redirects a page past the end to the last page with the filters kept', function () {
    $user = patientDirectoryUser(UserRole::Receptionist);
    $tenant = $user->tenant;

    foreach (range(1, 21) as $number) {
        patientDirectoryPatient($tenant, [
            'patient_code' => sprintf('PAT-%06d', $number),
            'full_name' => sprintf('Patient %02d', $number),
            'gender' => 'male',
        ]);
    }

    $response = $this->actingAs($user)
        ->get(route('patients.index', ['page' => 5, 'search' => 'Patient', 'gender' => 'male']));

    $response->assertRedirect();

    $location = (string) $response->headers->get('Location');

    expect($location)->toContain('page=2')
        ->toContain('search=Patient')
        ->toContain('gender=male');

    $emptyResponse = $this->actingAs($user)
        ->get(route('patients.index', ['page' => 3, 'search' => 'nobody matches this']));

    $emptyResponse->assertRedirect();

    expect((string) $emptyResponse->headers->get('Location'))->toContain('page=1')
        ->toContain('search=nobody');

    $this->actingAs($user)
        ->get(route('patients.index', ['page' => 2, 'gender' => 'male']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.current_page', 2)
        );
});

test('patient directory search treats LIKE wildcards and the escape character literally', function (string $search, string $expectedCode) {
    $user = patientDirectoryUser(UserRole::Receptionist);
    $tenant = $user->tenant;

    patientDirectoryPatient($tenant, [
        'patient_code' => 'PAT_001',
        'full_name' => 'Underscore Patient',
    ]);
    patientDirectoryPatient($tenant, [
        'patient_code' => 'PATX001',
        'full_name' => 'Plain Patient',
    ]);
    patientDirectoryPatient($tenant, [
        'patient_code' => 'PAT002',
        'full_name' => 'Percent % Sign',
    ]);
    patientDirectoryPatient($tenant, [
        'patient_code' => 'PAT003',
        'full_name' => 'Alert ! Patient',
    ]);

    $this->actingAs($user)
        ->get(route('patients.index', ['search' => $search]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.patient_code', $expectedCode)
        );
})->with([
    'underscore' => ['_', 'PAT_001'],
    'percent sign' => ['%', 'PAT002'],
    'escape character' => ['!', 'PAT003'],
]);

test('patient directory filters by gender and combines search with gender', function () {
    $user = patientDirectoryUser(UserRole::Doctor);
    $tenant = $user->tenant;

    $ahmad = patientDirectoryPatient($tenant, [
        'patient_code' => 'PAT-000001',
        'full_name' => 'Ahmad Wali',
        'gender' => 'male',
    ]);
    $bashir = patientDirectoryPatient($tenant, [
        'patient_code' => 'PAT-000002',
        'full_name' => 'Bashir Ahmad',
        'gender' => 'male',
    ]);
    $zarghuna = patientDirectoryPatient($tenant, [
        'patient_code' => 'PAT-000003',
        'full_name' => 'Zarghuna Ahmadi',
        'gender' => 'female',
    ]);

    $this->actingAs($user)
        ->get(route('patients.index', ['gender' => 'female']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.id', $zarghuna->id)
            ->where('filters.gender', 'female')
        );

    $this->actingAs($user)
        ->get(route('patients.index', [
            'search' => 'ahmad',
            'gender' => 'male',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 2)
            ->where('filters', [
                'search' => 'ahmad',
                'gender' => 'male',
            ])
            ->where('patients.data', fn ($patients): bool => collect($patients)->pluck('id')->all() === [$bashir->id, $ahmad->id])
        );

    $this->actingAs($user)
        ->get(route('patients.index', ['gender' => 'other']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 3)
            ->where('filters.gender', '')
        );
});

test('patient directory paginates twenty patients per page, keeps filters, and orders newest first', function () {
    $user = patientDirectoryUser(UserRole::Manager);
    $tenant = $user->tenant;
    $baseTime = Carbon::parse('2026-06-01 09:00:00');
    $patients = [];

    foreach (range(1, 23) as $number) {
        $patients[$number] = patientDirectoryPatient($tenant, [
            'patient_code' => sprintf('PAT-%06d', $number),
            'full_name' => sprintf('Patient %02d', $number),
            'gender' => 'male',
        ], $number === 1 ? $baseTime->copy()->addHours(5) : $baseTime->copy()->addMinutes($number));
    }

    $this->actingAs($user)
        ->get(route('patients.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 20)
            ->where('patients.data.0.id', $patients[1]->id)
            ->where('patients.data.1.id', $patients[23]->id)
            ->where('patients.data.19.id', $patients[5]->id)
            ->where('patients.total', 23)
            ->where('patients.per_page', 20)
            ->where('patients.current_page', 1)
            ->where('patients.last_page', 2)
            ->where('patients.from', 1)
            ->where('patients.to', 20)
        );

    $this->actingAs($user)
        ->get(route('patients.index', [
            'page' => 2,
            'search' => 'PAT',
            'gender' => 'male',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 3)
            ->where('patients.data.0.id', $patients[4]->id)
            ->where('patients.data.1.id', $patients[3]->id)
            ->where('patients.data.2.id', $patients[2]->id)
            ->where('patients.total', 23)
            ->where('patients.per_page', 20)
            ->where('patients.current_page', 2)
            ->where('patients.last_page', 2)
            ->where('patients.from', 21)
            ->where('patients.to', 23)
            ->where('patients.links', function ($links): bool {
                $secondPage = collect($links)->firstWhere('label', '2');

                return is_array($secondPage)
                    && is_string($secondPage['url'])
                    && str_contains($secondPage['url'], 'page=2')
                    && str_contains($secondPage['url'], 'search=PAT')
                    && str_contains($secondPage['url'], 'gender=male');
            })
            ->where('filters', [
                'search' => 'PAT',
                'gender' => 'male',
            ])
        );
});

test('patient directory resolves each last visit from the latest order with a constant query count', function () {
    $user = patientDirectoryUser(UserRole::Receptionist);
    $tenant = $user->tenant;

    $patient = patientDirectoryPatient($tenant, [
        'patient_code' => 'PAT-000001',
        'full_name' => 'Ahmad Wali',
    ]);
    patientDirectoryOrder($tenant, $patient, '2026-06-03 08:00:00');
    $latestOrder = patientDirectoryOrder($tenant, $patient, '2026-06-18 16:20:00');

    $this->actingAs($user)
        ->get(route('patients.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.last_visit_at', $latestOrder->created_at?->toIso8601String())
        );

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($user)
        ->get(route('patients.index'))
        ->assertOk();

    $queriesWithOnePatient = count(DB::getQueryLog());
    DB::flushQueryLog();

    foreach (range(2, 20) as $number) {
        $additionalPatient = patientDirectoryPatient($tenant, [
            'patient_code' => sprintf('PAT-%06d', $number),
            'full_name' => sprintf('Patient %02d', $number),
        ]);
        patientDirectoryOrder($tenant, $additionalPatient, '2026-06-10 10:00:00');
    }

    DB::flushQueryLog();

    $this->actingAs($user)
        ->get(route('patients.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('patients.data', 20));

    $queriesWithTwentyPatients = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queriesWithTwentyPatients)->toBe($queriesWithOnePatient);
});

test('patient directory never lists or matches patients from another tenant', function () {
    $user = patientDirectoryUser(UserRole::Doctor);
    $ownPatient = patientDirectoryPatient($user->tenant, [
        'patient_code' => 'PAT-000001',
        'full_name' => 'Own Tenant Patient',
    ]);

    $otherUser = patientDirectoryUser(UserRole::Doctor);
    $otherPatient = patientDirectoryPatient($otherUser->tenant, [
        'patient_code' => 'PAT-000002',
        'full_name' => 'Other Tenant Patient',
    ]);
    patientDirectoryOrder($otherUser->tenant, $otherPatient, '2026-06-18 16:20:00');

    $this->actingAs($user)
        ->get(route('patients.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 1)
            ->where('patients.data.0.id', $ownPatient->id)
            ->where('patients.total', 1)
        );

    $this->actingAs($user)
        ->get(route('patients.index', ['search' => 'Other Tenant']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 0)
            ->where('patients.total', 0)
        );

    $this->actingAs($user)
        ->get(route('patients.index', ['search' => 'PAT-000002']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('patients.data', 0)
            ->where('patients.total', 0)
        );
});

test('platform administrators are forbidden from the patient directory', function () {
    $admin = User::factory()->platformAdmin()->create();
    $tenant = Tenant::factory()->create();
    patientDirectoryPatient($tenant);

    $this->actingAs($admin)
        ->get(route('patients.index'))
        ->assertForbidden();
});

test('guests are redirected to login from the patient directory', function () {
    $this->get(route('patients.index'))->assertRedirect(route('login'));
});
