<?php

use App\Actions\Catalog\ApplyStarterCatalog;
use App\Actions\Fortify\CreateNewUser;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\LabTest;
use App\Models\LabTestComponent;
use App\Models\Plan;
use App\Models\ReferenceRange;
use App\Models\Tenant;
use App\Models\TestCategory;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

dataset('registration plans', [
    'solo' => ['solo', UserRole::Owner, 1],
    'basic' => ['basic', UserRole::LabTechnician, 2],
    'standard' => ['standard', UserRole::Receptionist, 3],
    'professional' => ['professional', UserRole::Manager, 4],
]);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function onboardingRegistrationPayload(array $overrides = []): array
{
    return [
        'laboratory_name' => 'Kabul Central Laboratory',
        'name' => 'Test Owner',
        'email' => 'owner@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'plan' => 'basic',
        'role' => UserRole::Doctor->value,
        ...$overrides,
    ];
}

test('registration screen lists the active plans and their allowed roles', function () {
    $this->seed(PlanSeeder::class);
    Plan::factory()->create([
        'slug' => 'legacy',
        'name' => 'Legacy',
        'allowed_roles' => [UserRole::Doctor->value],
        'is_active' => false,
        'sort_order' => 5,
    ]);

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('auth/register')
            ->has('passwordRules')
            ->has('plans', 4)
            ->where('plans.0.slug', 'solo')
            ->where('plans.0.name', 'Solo')
            ->where('plans.0.max_users', 1)
            ->where('plans.0.role_locked', true)
            ->where('plans.0.roles', [
                ['value' => 'Owner', 'label' => 'Laboratory Owner'],
            ])
            ->where('plans.1.slug', 'basic')
            ->where('plans.1.name', 'Basic')
            ->where('plans.1.max_users', 2)
            ->where('plans.1.role_locked', false)
            ->where('plans.1.roles', [
                ['value' => 'Doctor', 'label' => 'Doctor'],
                ['value' => 'LabTechnician', 'label' => 'Lab Technician'],
            ])
            ->where('plans.2.slug', 'standard')
            ->where('plans.2.max_users', 3)
            ->where('plans.3.slug', 'professional')
            ->where('plans.3.name', 'Professional')
            ->where('plans.3.max_users', 4)
        );
});

test('new users can register a laboratory on each plan', function (string $slug, UserRole $role, int $maxUsers) {
    $this->seed(PlanSeeder::class);

    $response = $this->post(route('register.store'), onboardingRegistrationPayload([
        'plan' => $slug,
        'role' => $role->value,
    ]));

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $tenant = Tenant::query()->where('slug', 'kabul-central-laboratory')->sole();
    $user = User::query()->where('email', 'owner@example.com')->sole();

    expect($user->tenant_id)->toBe($tenant->id)
        ->and($user->name)->toBe('Test Owner')
        ->and($user->role)->toBe($role)
        ->and($user->is_owner)->toBeTrue()
        ->and($user->is_active)->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeTrue()
        ->and($tenant->plan->slug)->toBe($slug)
        ->and($tenant->plan->max_users)->toBe($maxUsers)
        ->and($tenant->name)->toBe('Kabul Central Laboratory')
        ->and($tenant->email)->toBe('owner@example.com')
        ->and($tenant->timezone)->toBe('Asia/Kabul')
        ->and($tenant->currency)->toBe('AFN')
        ->and($tenant->status)->toBe(TenantStatus::Active)
        ->and($tenant->plan_started_at)->not->toBeNull()
        ->and($tenant->activeUsersCount())->toBe(1)
        ->and($tenant->canAddUser())->toBe($maxUsers > 1);

    TenantContext::run($tenant, function () use ($tenant): void {
        expect(TestCategory::query()->count())->toBe(7)
            ->and(LabTest::query()->count())->toBe(19)
            ->and(LabTestComponent::query()->count())->toBeGreaterThan(0)
            ->and(ReferenceRange::query()->count())->toBeGreaterThan(0)
            ->and(DB::table('lab_tests')->where('tenant_id', $tenant->id)->count())->toBe(19);
    });
})->with('registration plans');

test('solo plan fixes the role to Owner when no role is submitted', function () {
    $this->seed(PlanSeeder::class);
    $payload = onboardingRegistrationPayload(['plan' => 'solo']);
    unset($payload['role']);

    $response = $this->post(route('register.store'), $payload);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'owner@example.com')->sole();

    expect($user->tenant->plan->slug)->toBe('solo')
        ->and($user->role)->toBe(UserRole::Owner)
        ->and($user->is_owner)->toBeTrue();
});

test('registration rejects a role that is not allowed on the chosen plan', function (string $plan, string $role, string $message) {
    $this->seed(PlanSeeder::class);

    $response = $this->from(route('register'))->post(
        route('register.store'),
        onboardingRegistrationPayload(['plan' => $plan, 'role' => $role]),
    );

    $response->assertRedirect(route('register'))
        ->assertSessionHasErrors(['role' => $message]);
    $this->assertGuest();

    expect(Tenant::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
})->with([
    'solo with doctor' => ['solo', 'Doctor', 'The Owner role is required on the Solo plan.'],
    'basic with receptionist' => ['basic', 'Receptionist', 'The selected role is not allowed on the Basic plan.'],
    'standard with manager' => ['standard', 'Manager', 'The selected role is not allowed on the Standard plan.'],
    'professional with owner' => ['professional', 'Owner', 'The selected role is not allowed on the Professional plan.'],
    'basic with unknown role' => ['basic', 'Unknown', 'The selected role is not allowed on the Basic plan.'],
]);

test('non-solo registration requires a role', function () {
    $this->seed(PlanSeeder::class);
    $payload = onboardingRegistrationPayload(['plan' => 'basic']);
    unset($payload['role']);

    $response = $this->from(route('register'))->post(route('register.store'), $payload);

    $response->assertRedirect(route('register'))
        ->assertSessionHasErrors(['role' => 'Please select a role for the Basic plan.']);
    $this->assertGuest();

    expect(Tenant::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
});

test('registration rejects unknown or inactive plans', function () {
    $this->seed(PlanSeeder::class);
    Plan::factory()->create([
        'slug' => 'legacy',
        'name' => 'Legacy',
        'allowed_roles' => [UserRole::Doctor->value],
        'is_active' => false,
    ]);

    foreach (['legacy', 'does-not-exist'] as $plan) {
        $response = $this->from(route('register'))->post(
            route('register.store'),
            onboardingRegistrationPayload(['plan' => $plan]),
        );

        $response->assertRedirect(route('register'))
            ->assertSessionHasErrors(['plan' => 'The selected plan is not available.']);
    }

    $this->assertGuest();

    expect(Tenant::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
});

test('registration rejects a duplicate email address', function () {
    $this->seed(PlanSeeder::class);
    User::factory()->create(['email' => 'owner@example.com']);

    $tenantCount = Tenant::query()->count();
    $userCount = User::query()->count();

    $response = $this->from(route('register'))->post(
        route('register.store'),
        onboardingRegistrationPayload([
            'laboratory_name' => 'Herat General Laboratory',
            'email' => 'owner@example.com',
        ]),
    );

    $response->assertRedirect(route('register'))
        ->assertSessionHasErrors(['email' => 'An account with this email address already exists.']);
    $this->assertGuest();

    expect(Tenant::query()->count())->toBe($tenantCount)
        ->and(Tenant::query()->where('slug', 'herat-general-laboratory')->exists())->toBeFalse()
        ->and(User::query()->count())->toBe($userCount);
});

test('registration rejects a laboratory name whose slug already exists', function () {
    $this->seed(PlanSeeder::class);
    Tenant::factory()->create([
        'name' => 'Kabul Central Laboratory',
        'slug' => 'kabul-central-laboratory',
    ]);
    $tenantCount = Tenant::query()->count();

    $response = $this->from(route('register'))->post(
        route('register.store'),
        onboardingRegistrationPayload([
            'laboratory_name' => 'Kabul Central Laboratory!!',
            'email' => 'new.owner@example.com',
        ]),
    );

    $response->assertRedirect(route('register'))
        ->assertSessionHasErrors([
            'laboratory_name' => 'A laboratory with this name already exists. Please choose a different name.',
        ]);
    $this->assertGuest();

    expect(Tenant::query()->count())->toBe($tenantCount)
        ->and(User::query()->where('email', 'new.owner@example.com')->exists())->toBeFalse();
});

test('registration rejects a laboratory name without letters or numbers', function () {
    $this->seed(PlanSeeder::class);

    $response = $this->from(route('register'))->post(
        route('register.store'),
        onboardingRegistrationPayload(['laboratory_name' => '!!!']),
    );

    $response->assertRedirect(route('register'))
        ->assertSessionHasErrors([
            'laboratory_name' => 'The laboratory name must contain letters or numbers.',
        ]);
    $this->assertGuest();

    expect(Tenant::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
});

test('registration rolls back the laboratory, owner and partial catalog when onboarding fails', function () {
    $this->seed(PlanSeeder::class);

    $this->app->bind(ApplyStarterCatalog::class, function (): ApplyStarterCatalog {
        return new class extends ApplyStarterCatalog
        {
            public function __construct() {}

            public function handle(Tenant $tenant, ?User $actor = null): array
            {
                TenantContext::run($tenant, function (): void {
                    TestCategory::factory()->create(['name' => 'Partially Seeded']);
                });

                throw new RuntimeException('Starter catalog failed.');
            }
        };
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->post(route('register.store'), onboardingRegistrationPayload()))
        ->toThrow(RuntimeException::class, 'Starter catalog failed.');

    $this->assertGuest();

    expect(Tenant::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0)
        ->and(DB::table('test_categories')->count())->toBe(0)
        ->and(DB::table('lab_tests')->count())->toBe(0)
        ->and(app(TenantContext::class)->hasTenant())->toBeFalse();
});

test('registrations are rate limited per IP address after the hourly limit', function () {
    $this->seed(PlanSeeder::class);
    RateLimiter::increment('register|127.0.0.1', amount: CreateNewUser::MAX_REGISTRATIONS_PER_HOUR - 1);

    $this->post(route('register.store'), onboardingRegistrationPayload())
        ->assertRedirect(route('dashboard', absolute: false));

    auth()->logout();

    $response = $this->from(route('register'))->post(
        route('register.store'),
        onboardingRegistrationPayload([
            'laboratory_name' => 'Herat General Laboratory',
            'email' => 'herat.owner@example.com',
        ]),
    );

    $response->assertRedirect(route('register'))
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    expect(Tenant::query()->pluck('slug')->all())->toBe(['kabul-central-laboratory'])
        ->and(User::query()->where('email', 'herat.owner@example.com')->exists())->toBeFalse();
});
