<?php

use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Patient;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'auth'])->group(function () {
        Route::get('/_test/patients/{patient}', fn (Patient $patient) => response()->json(['id' => $patient->id]));
        Route::get('/_test/orders/{order}', fn (Order $order) => response()->json(['id' => $order->id]));
        Route::get('/_test/invoices/{invoice}', fn (Invoice $invoice) => response()->json(['id' => $invoice->id]));
    });
});

dataset('bound routes', [
    'patient' => ['/_test/patients/', Patient::class],
    'order' => ['/_test/orders/', Order::class],
    'invoice' => ['/_test/invoices/', Invoice::class],
]);

test('implicit route model binding resolves records within the users tenant', function (string $prefix, string $modelClass) {
    $user = User::factory()->create();

    $record = TenantContext::run($user->tenant_id, fn () => $modelClass::factory()->create());

    $this->actingAs($user)
        ->getJson($prefix.$record->id)
        ->assertOk()
        ->assertExactJson(['id' => $record->id]);
})->with('bound routes');

test('implicit route model binding returns 404 for records owned by another tenant', function (string $prefix, string $modelClass) {
    $userA = User::factory()->create();
    $tenantB = Tenant::factory()->create();

    $recordB = TenantContext::run($tenantB, fn () => $modelClass::factory()->create());

    $this->actingAs($userA)
        ->getJson($prefix.$recordB->id)
        ->assertNotFound();
})->with('bound routes');

test('platform admins must enter a tenant context before route model binding can resolve tenant records', function () {
    $tenant = Tenant::factory()->create();
    $patient = TenantContext::run($tenant, fn () => Patient::factory()->create());
    $admin = User::factory()->platformAdmin()->create();

    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($admin)->getJson('/_test/patients/'.$patient->id))
        ->toThrow(TenantNotResolvedException::class);
});
