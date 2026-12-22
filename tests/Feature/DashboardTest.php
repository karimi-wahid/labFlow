<?php

use App\Actions\Catalog\ApplyStarterCatalog;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Patient;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\PlanSeeder;
use Inertia\Testing\AssertableInertia;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard with their onboarding checklist', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dashboard')
            ->where('onboarding.completed_count', 1)
            ->where('onboarding.total_count', 5)
            ->where('onboarding.is_complete', false)
            ->has('onboarding.items', 5)
            ->where('onboarding.items.0.key', 'create_laboratory')
            ->where('onboarding.items.0.completed', true)
            ->where('onboarding.items.1.key', 'starter_catalog')
            ->where('onboarding.items.1.completed', false)
            ->where('onboarding.items.2.key', 'add_team_member')
            ->where('onboarding.items.2.completed', false)
            ->where('onboarding.items.3.key', 'register_patient')
            ->where('onboarding.items.3.completed', false)
            ->where('onboarding.items.4.key', 'create_order')
            ->where('onboarding.items.4.completed', false)
        );
});

test('a newly registered solo laboratory sees two of four onboarding steps complete', function () {
    $this->seed(PlanSeeder::class);

    $this->post(route('register.store'), [
        'laboratory_name' => 'Kabul Solo Laboratory',
        'name' => 'Solo Owner',
        'email' => 'solo.owner@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'plan' => 'solo',
        'role' => UserRole::Owner->value,
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dashboard')
            ->where('onboarding.completed_count', 2)
            ->where('onboarding.total_count', 4)
            ->where('onboarding.is_complete', false)
            ->has('onboarding.items', 4)
            ->where('onboarding.items.0.key', 'create_laboratory')
            ->where('onboarding.items.0.description', 'Your laboratory workspace is ready on the Solo plan.')
            ->where('onboarding.items.0.completed', true)
            ->where('onboarding.items.1.key', 'starter_catalog')
            ->where('onboarding.items.1.completed', true)
            ->where('onboarding.items.2.key', 'register_patient')
            ->where('onboarding.items.2.completed', false)
            ->where('onboarding.items.3.key', 'create_order')
            ->where('onboarding.items.3.completed', false)
        );
});

test('a multi-user laboratory completes onboarding after adding staff, a patient and an order', function () {
    $this->seed(PlanSeeder::class);
    $plan = Plan::query()->where('slug', 'basic')->firstOrFail();
    $tenant = Tenant::factory()->create([
        'plan_id' => $plan->id,
        'name' => 'Basic Laboratory',
    ]);

    $owner = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::Doctor,
        'is_owner' => true,
        'is_active' => true,
    ]);
    User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::LabTechnician,
        'is_active' => true,
    ]);

    app(ApplyStarterCatalog::class)->handle($tenant);

    TenantContext::run($tenant, function (): void {
        $patient = Patient::factory()->create();
        Order::factory()->create(['patient_id' => $patient->id]);
    });

    $this->actingAs($owner);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dashboard')
            ->where('onboarding.completed_count', 5)
            ->where('onboarding.total_count', 5)
            ->where('onboarding.is_complete', true)
            ->has('onboarding.items', 5)
            ->where('onboarding.items.2.key', 'add_team_member')
            ->where('onboarding.items.2.completed', true)
            ->where('onboarding.items.3.key', 'register_patient')
            ->where('onboarding.items.3.completed', true)
            ->where('onboarding.items.4.key', 'create_order')
            ->where('onboarding.items.4.completed', true)
        );
});

test('platform admins have no onboarding checklist', function () {
    $admin = User::factory()->platformAdmin()->create();
    $this->actingAs($admin);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dashboard')
            ->where('onboarding', null)
        );
});
