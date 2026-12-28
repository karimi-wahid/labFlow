<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Patients\PatientController;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Orders\OrderHistoryPayload;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-06-15 10:00:00'));
});

dataset('patient profile roles', [
    'owner' => [UserRole::Owner, false, true, true],
    'doctor' => [UserRole::Doctor, false, true, true],
    'doctor with owner flag' => [UserRole::Doctor, true, true, true],
    'receptionist' => [UserRole::Receptionist, false, true, false],
    'lab technician' => [UserRole::LabTechnician, false, false, false],
    'manager' => [UserRole::Manager, false, false, false],
]);

function patientProfileUser(UserRole $role, bool $isOwner = false): User
{
    return User::factory()->create([
        'role' => $role,
        'is_owner' => $isOwner,
    ]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function patientProfilePatient(Tenant $tenant, array $attributes = []): Patient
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

/**
 * @param  array<string, mixed>  $attributes
 */
function patientProfileOrder(
    Tenant $tenant,
    Patient $patient,
    array $attributes = [],
    ?string $createdAt = null,
): Order {
    return TenantContext::run($tenant, function () use ($patient, $attributes, $createdAt): Order {
        $order = Order::factory()->create([
            'patient_id' => $patient->id,
            ...$attributes,
        ]);

        if ($createdAt !== null) {
            $order->forceFill(['created_at' => Carbon::parse($createdAt)])->saveQuietly();
        }

        return $order;
    });
}

/**
 * @param  array<string, mixed>  $attributes
 */
function patientProfileInvoice(Tenant $tenant, Order $order, array $attributes = []): Invoice
{
    return TenantContext::run($tenant, fn (): Invoice => Invoice::factory()->create([
        'order_id' => $order->id,
        ...$attributes,
    ]));
}

test('patient profile shows demographics and order history with invoice totals newest first', function () {
    $user = patientProfileUser(UserRole::Doctor);
    $tenant = $user->tenant;
    $patient = patientProfilePatient($tenant);
    $otherPatient = patientProfilePatient($tenant, ['patient_code' => 'PAT-000002', 'full_name' => 'Other Patient']);

    $pendingOrder = patientProfileOrder($tenant, $patient, [
        'order_number' => 'ORD-000001',
        'status' => OrderStatus::Pending,
    ], '2026-06-05 09:00:00');
    patientProfileInvoice($tenant, $pendingOrder, [
        'subtotal_minor' => 123456,
        'total_minor' => 123456,
        'paid_minor' => 23456,
        'balance_minor' => 100000,
    ]);

    $inProgressOrder = patientProfileOrder($tenant, $patient, [
        'order_number' => 'ORD-000002',
        'status' => OrderStatus::InProgress,
    ], '2026-06-08 09:00:00');

    $completedOrder = patientProfileOrder($tenant, $patient, [
        'order_number' => 'ORD-000003',
        'status' => OrderStatus::Completed,
    ], '2026-06-12 14:45:00');
    patientProfileInvoice($tenant, $completedOrder, [
        'subtotal_minor' => 250000,
        'total_minor' => 250000,
        'paid_minor' => 200000,
        'balance_minor' => 50000,
    ]);

    $cancelledOrder = patientProfileOrder($tenant, $patient, [
        'order_number' => 'ORD-000004',
        'status' => OrderStatus::Cancelled,
    ], '2026-06-14 08:00:00');

    patientProfileOrder($tenant, $otherPatient, [
        'order_number' => 'ORD-000005',
        'status' => OrderStatus::Completed,
    ], '2026-06-15 09:30:00');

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
            ->where('can', [
                'update' => true,
                'create_order' => true,
            ])
            ->has('orders', 4)
            ->where('orders_total', 4)
            ->where('orders.0', [
                'id' => $cancelledOrder->id,
                'order_number' => 'ORD-000004',
                'created_at' => $cancelledOrder->created_at?->toIso8601String(),
                'status' => 'cancelled',
                'status_label' => 'Cancelled',
                'total_minor' => null,
                'total_formatted' => null,
                'balance_minor' => null,
                'balance_formatted' => null,
                'report_url' => null,
            ])
            ->where('orders.1', [
                'id' => $completedOrder->id,
                'order_number' => 'ORD-000003',
                'created_at' => $completedOrder->created_at?->toIso8601String(),
                'status' => 'completed',
                'status_label' => 'Completed',
                'total_minor' => 250000,
                'total_formatted' => 'AFN 2,500',
                'balance_minor' => 50000,
                'balance_formatted' => 'AFN 500',
                'report_url' => '/orders/'.$completedOrder->id.'/report',
            ])
            ->where('orders.2', [
                'id' => $inProgressOrder->id,
                'order_number' => 'ORD-000002',
                'created_at' => $inProgressOrder->created_at?->toIso8601String(),
                'status' => 'in_progress',
                'status_label' => 'In Progress',
                'total_minor' => null,
                'total_formatted' => null,
                'balance_minor' => null,
                'balance_formatted' => null,
                'report_url' => null,
            ])
            ->where('orders.3', [
                'id' => $pendingOrder->id,
                'order_number' => 'ORD-000001',
                'created_at' => $pendingOrder->created_at?->toIso8601String(),
                'status' => 'pending',
                'status_label' => 'Pending',
                'total_minor' => 123456,
                'total_formatted' => 'AFN 1,234.56',
                'balance_minor' => 100000,
                'balance_formatted' => 'AFN 1,000',
                'report_url' => null,
            ])
        );
});

test('patient profile exposes edit and new order actions by role', function (
    UserRole $role,
    bool $isOwner,
    bool $canUpdate,
    bool $canCreateOrder,
) {
    $user = patientProfileUser($role, $isOwner);
    $tenant = $user->tenant;
    $patient = patientProfilePatient($tenant);
    $completedOrder = patientProfileOrder($tenant, $patient, [
        'order_number' => 'ORD-000001',
        'status' => OrderStatus::Completed,
    ]);

    $this->actingAs($user)
        ->get(route('patients.show', $patient))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('patients/show')
            ->where('can', [
                'update' => $canUpdate,
                'create_order' => $canCreateOrder,
            ])
            ->where('orders.0.report_url', '/orders/'.$completedOrder->id.'/report')
        );
})->with('patient profile roles');

test('patient profile has an empty order history when the patient has no orders', function () {
    $user = patientProfileUser(UserRole::Receptionist);
    $tenant = $user->tenant;
    $patient = patientProfilePatient($tenant);

    $this->actingAs($user)
        ->get(route('patients.show', $patient))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('patients/show')
            ->has('orders', 0)
            ->where('can', [
                'update' => true,
                'create_order' => false,
            ])
        );
});

test('order history payload omits the report link when the viewer cannot view reports', function () {
    $tenant = Tenant::factory()->create();
    $patient = patientProfilePatient($tenant);
    $completedOrder = patientProfileOrder($tenant, $patient, [
        'order_number' => 'ORD-000001',
        'status' => OrderStatus::Completed,
    ]);

    $payload = TenantContext::run(
        $tenant,
        fn (): array => OrderHistoryPayload::from(
            $completedOrder->load('invoice'),
            canViewReport: false,
        ),
    );

    expect($payload['report_url'])->toBeNull();
});

test('patient profile shows the latest fifty orders and the total count', function () {
    $user = patientProfileUser(UserRole::Doctor);
    $tenant = $user->tenant;
    $patient = patientProfilePatient($tenant);
    $orders = [];

    foreach (range(1, PatientController::ORDER_HISTORY_LIMIT + 1) as $number) {
        $orders[$number] = patientProfileOrder($tenant, $patient, [
            'order_number' => sprintf('ORD-%06d', $number),
        ], Carbon::parse('2026-01-01 09:00:00')->addDays($number)->toDateTimeString());
    }

    $this->actingAs($user)
        ->get(route('patients.show', $patient))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('orders', PatientController::ORDER_HISTORY_LIMIT)
            ->where('orders_total', PatientController::ORDER_HISTORY_LIMIT + 1)
            ->where('orders.0.id', $orders[PatientController::ORDER_HISTORY_LIMIT + 1]->id)
            ->where('orders.'.(PatientController::ORDER_HISTORY_LIMIT - 1).'.id', $orders[2]->id)
        );
});

test('new order quick action placeholder requires orders.create', function () {
    $doctor = patientProfileUser(UserRole::Doctor);
    $receptionist = patientProfileUser(UserRole::Receptionist);
    $patient = patientProfilePatient($doctor->tenant);

    $this->actingAs($doctor)
        ->get(route('orders.create', ['patient' => $patient->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('placeholder')
            ->where('title', 'New order')
        );

    $this->actingAs($receptionist)
        ->get(route('orders.create', ['patient' => $patient->id]))
        ->assertForbidden();
});

test('report placeholder is tenant scoped', function () {
    $user = patientProfileUser(UserRole::Doctor);
    $tenant = $user->tenant;
    $patient = patientProfilePatient($tenant);
    $order = patientProfileOrder($tenant, $patient, [
        'order_number' => 'ORD-000001',
        'status' => OrderStatus::Completed,
    ]);

    $otherUser = patientProfileUser(UserRole::Receptionist);
    $otherPatient = patientProfilePatient($otherUser->tenant, ['patient_code' => 'PAT-000001']);
    $otherOrder = patientProfileOrder($otherUser->tenant, $otherPatient, [
        'order_number' => 'ORD-000001',
        'status' => OrderStatus::Completed,
    ]);

    $this->actingAs($user)
        ->get(route('orders.report', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('placeholder')
            ->where('title', 'Lab report')
            ->where('description', 'The report for order ORD-000001 is coming in a later release.')
        );

    $this->actingAs($user)
        ->get(route('orders.report', $otherOrder))
        ->assertNotFound();
});

test('report placeholder returns 404 for orders that are not completed', function (OrderStatus $status) {
    $user = patientProfileUser(UserRole::Receptionist);
    $tenant = $user->tenant;
    $patient = patientProfilePatient($tenant);
    $order = patientProfileOrder($tenant, $patient, [
        'order_number' => 'ORD-000001',
        'status' => $status,
    ]);

    $this->actingAs($user)
        ->get(route('orders.report', $order))
        ->assertNotFound();
})->with([
    'pending' => [OrderStatus::Pending],
    'in progress' => [OrderStatus::InProgress],
    'cancelled' => [OrderStatus::Cancelled],
]);

test('report placeholder is forbidden to platform administrators and redirects guests', function () {
    $tenant = Tenant::factory()->create();
    $patient = patientProfilePatient($tenant);
    $order = patientProfileOrder($tenant, $patient, [
        'order_number' => 'ORD-000001',
        'status' => OrderStatus::Completed,
    ]);

    $this->get(route('orders.report', $order))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->platformAdmin()->create())
        ->get(route('orders.report', $order))
        ->assertForbidden();
});
