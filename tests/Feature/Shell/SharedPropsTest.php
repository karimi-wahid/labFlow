<?php

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Patient;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Support\SessionKey;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * The full Inertia page object, including the deferred and once-prop metadata.
 *
 * @return array<string, mixed>
 */
function shellPageObject(TestResponse $response): array
{
    return json_decode(json_encode($response->viewData('page')), true);
}

test('tenant users receive tenant, plan, auth user and deferred counter props', function () {
    $this->seed(PlanSeeder::class);

    $plan = Plan::query()->where('slug', 'professional')->firstOrFail();

    $tenant = Tenant::factory()->create([
        'plan_id' => $plan->id,
        'name' => 'Kabul Diagnostics Laboratory',
        'logo_path' => 'logos/kabul.png',
    ]);

    $user = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::Manager,
        'is_owner' => false,
    ]);

    User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::Doctor,
        'is_active' => true,
    ]);

    User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::Doctor,
        'is_active' => false,
    ]);

    TenantContext::run($tenant, function (): void {
        $patient = Patient::factory()->create();
        Patient::factory()->create();
        Order::factory()->create(['patient_id' => $patient->id]);
    });

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('tenant.id', $tenant->id)
            ->where('tenant.name', 'Kabul Diagnostics Laboratory')
            ->where('tenant.slug', $tenant->slug)
            ->where('tenant.logo', Storage::disk('public')->url('logos/kabul.png'))
            ->where('tenant.status', 'active')
            ->where('plan.slug', 'professional')
            ->where('plan.name', 'Professional')
            ->where('plan.seats', 4)
            ->where('plan.roles', [
                ['value' => 'Doctor', 'label' => 'Doctor'],
                ['value' => 'Receptionist', 'label' => 'Receptionist'],
                ['value' => 'LabTechnician', 'label' => 'Lab Technician'],
                ['value' => 'Manager', 'label' => 'Manager'],
            ])
            ->where('auth.user.id', $user->id)
            ->where('auth.user.role', UserRole::Manager->value)
            ->where('auth.user.role_label', UserRole::Manager->label())
            ->where('auth.user.is_owner', false)
            ->where('auth.user.permissions', $user->permissionValues())
            ->missing('flash')
            ->missing('counters')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('counters.patients', 2)
                ->where('counters.orders', 1)
                ->where('counters.team', 2)
            )
        );
});

test('flash toast is sent as native Inertia flash data only', function () {
    $user = User::factory()->create();
    $toast = ['type' => 'success', 'message' => 'Laboratory settings saved.'];

    $this->actingAs($user)
        ->withSession([SessionKey::FLASH_DATA => ['toast' => $toast]])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('flash')
            ->hasFlash('toast', $toast)
        );
});

test('platform admins receive null tenant, plan and counter props', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('auth.user.is_platform_admin', true)
            ->where('tenant', null)
            ->where('plan', null)
            ->where('navigation', [
                [
                    'key' => 'dashboard',
                    'title' => 'Dashboard',
                    'href' => route('dashboard', absolute: false),
                    'icon' => 'dashboard',
                ],
            ])
            ->where('counters', null)
        );
});

test('shared tenant and plan props are loaded without duplicate queries', function () {
    $this->seed(PlanSeeder::class);

    $plan = Plan::query()->where('slug', 'professional')->firstOrFail();
    $tenant = Tenant::factory()->create(['plan_id' => $plan->id]);
    $user = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => UserRole::Manager,
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    } finally {
        DB::disableQueryLog();
    }

    $queries = collect(DB::getQueryLog())->pluck('query');

    expect($queries->filter(fn (string $sql) => preg_match('/from\s+["`\[]?tenants["`\]]?/i', $sql) === 1))->toHaveCount(1)
        ->and($queries->filter(fn (string $sql) => preg_match('/from\s+["`\[]?plans["`\]]?/i', $sql) === 1))->toHaveCount(1);
});

test('counters only include the counts the user may see', function (string $planSlug, UserRole $role, bool $isOwner, array $expectedKeys) {
    $this->seed(PlanSeeder::class);

    $tenant = Tenant::factory()->create([
        'plan_id' => Plan::query()->where('slug', $planSlug)->value('id'),
    ]);
    $user = User::factory()->create([
        'tenant_id' => $tenant->id,
        'role' => $role,
        'is_owner' => $isOwner,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('counters', fn ($counters): bool => array_keys(collect($counters)->all()) === $expectedKeys)
            )
        );
})->with([
    'solo owner sees no team count' => ['solo', UserRole::Owner, true, ['patients', 'orders']],
    'receptionist' => ['standard', UserRole::Receptionist, false, ['patients', 'orders']],
    'manager' => ['professional', UserRole::Manager, false, ['patients', 'orders', 'team']],
]);

test('counters are loaded once and reused on pages that do not show them', function () {
    $user = User::factory()->role(UserRole::Manager)->create();

    $this->actingAs($user);

    $firstVisit = shellPageObject($this->get(route('plan'))->assertOk());

    expect($firstVisit['deferredProps'] ?? [])->toBe(['default' => ['counters']])
        ->and($firstVisit['onceProps']['counters']['expiresAt'] ?? null)->toBeInt();

    $laterVisit = shellPageObject($this->withHeaders(['X-Inertia-Except-Once-Props' => 'counters'])
        ->get(route('plan'))
        ->assertOk());

    expect($laterVisit['deferredProps'] ?? [])->toBe([]);
});

test('the dashboard always reloads the counters it displays', function () {
    $user = User::factory()->role(UserRole::Manager)->create();

    $page = shellPageObject($this->actingAs($user)
        ->withHeaders(['X-Inertia-Except-Once-Props' => 'counters'])
        ->get(route('dashboard'))
        ->assertOk());

    expect($page['deferredProps'] ?? [])->toBe(['default' => ['counters']]);
});

test('guests do not request deferred counters', function () {
    $page = shellPageObject($this->get(route('login'))->assertOk());

    expect($page['props']['counters'])->toBeNull()
        ->and($page['deferredProps'] ?? [])->toBe([]);
});
