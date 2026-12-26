<?php

use App\Actions\Catalog\ApplyStarterCatalog;
use App\Actions\Onboarding\RegisterLaboratory;
use App\Enums\UserRole;
use App\Exceptions\Domain\PlanRoleNotAllowedException;
use App\Models\AuditLog;
use App\Models\LabTest;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantSequence;
use App\Models\TestCategory;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

function onboardingPlan(string $slug): Plan
{
    (new PlanSeeder)->run();

    return Plan::query()->where('slug', $slug)->firstOrFail();
}

/**
 * Run an action expected to fail validation and return its error messages.
 *
 * @param  Closure(): mixed  $callback
 * @return array<string, array<int, string>>
 */
function onboardingValidationErrors(Closure $callback): array
{
    try {
        $callback();
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

test('register laboratory action creates the tenant, owner and starter catalog', function () {
    $plan = onboardingPlan('basic');

    $user = app(RegisterLaboratory::class)->handle(
        'Kabul Central Laboratory',
        'Owner Name',
        'owner@example.test',
        'secret-password',
        $plan,
        UserRole::Doctor,
    );

    $tenant = $user->tenant;

    expect($tenant)->not->toBeNull()
        ->and($tenant->name)->toBe('Kabul Central Laboratory')
        ->and($tenant->slug)->toBe('kabul-central-laboratory')
        ->and($tenant->plan_id)->toBe($plan->id)
        ->and($tenant->email)->toBe('owner@example.test')
        ->and($tenant->timezone)->toBe('Asia/Kabul')
        ->and($tenant->currency)->toBe('AFN')
        ->and($tenant->plan_started_at)->not->toBeNull()
        ->and($user->tenant_id)->toBe($tenant->id)
        ->and($user->name)->toBe('Owner Name')
        ->and($user->email)->toBe('owner@example.test')
        ->and($user->role)->toBe(UserRole::Doctor)
        ->and($user->is_owner)->toBeTrue()
        ->and($user->is_active)->toBeTrue()
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();

    TenantContext::run($tenant, function (): void {
        expect(TestCategory::query()->count())->toBe(7)
            ->and(LabTest::query()->count())->toBe(19)
            ->and(TenantSequence::query()->orderBy('key')->pluck('next_number', 'key')->all())->toBe([
                'INV' => 1,
                'ORD' => 1,
                'PAT' => 1,
                'SMP' => 1,
            ]);
    });

    $auditLog = TenantContext::run($tenant, fn () => AuditLog::query()->sole());

    expect($auditLog->event)->toBe('catalog.starter_catalog.applied')
        ->and($auditLog->user_id)->toBe($user->id)
        ->and($auditLog->properties['added_codes'])->toHaveCount(19)
        ->and(app(TenantContext::class)->hasTenant())->toBeFalse();
});

test('register laboratory action rejects a role that is not allowed on the plan', function () {
    $plan = onboardingPlan('basic');

    expect(fn () => app(RegisterLaboratory::class)->handle(
        'Kabul Central Laboratory',
        'Owner Name',
        'owner@example.test',
        'secret-password',
        $plan,
        UserRole::Manager,
    ))->toThrow(
        PlanRoleNotAllowedException::class,
        'The [Manager] role is not allowed on this laboratory\'s plan.',
    );

    expect(Tenant::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
});

test('register laboratory action maps a duplicate laboratory slug to a validation error', function () {
    $plan = onboardingPlan('basic');
    Tenant::factory()->create([
        'name' => 'Kabul Central Laboratory',
        'slug' => 'kabul-central-laboratory',
    ]);
    $tenantCount = Tenant::query()->count();

    $errors = onboardingValidationErrors(fn () => app(RegisterLaboratory::class)->handle(
        'Kabul Central Laboratory',
        'Owner Name',
        'owner@example.test',
        'secret-password',
        $plan,
        UserRole::Doctor,
    ));

    expect($errors)->toBe([
        'laboratory_name' => ['A laboratory with this name already exists. Please choose a different name.'],
    ])->and(Tenant::query()->count())->toBe($tenantCount)
        ->and(User::query()->where('email', 'owner@example.test')->exists())->toBeFalse();
});

test('register laboratory action maps a duplicate email to a validation error and rolls back the tenant', function () {
    $plan = onboardingPlan('basic');
    User::factory()->create(['email' => 'owner@example.test']);
    $tenantCount = Tenant::query()->count();
    $userCount = User::query()->count();

    $errors = onboardingValidationErrors(fn () => app(RegisterLaboratory::class)->handle(
        'Kabul Central Laboratory',
        'Owner Name',
        'owner@example.test',
        'secret-password',
        $plan,
        UserRole::Doctor,
    ));

    expect($errors)->toBe([
        'email' => ['An account with this email address already exists.'],
    ])->and(Tenant::query()->count())->toBe($tenantCount)
        ->and(Tenant::query()->where('slug', 'kabul-central-laboratory')->exists())->toBeFalse()
        ->and(User::query()->count())->toBe($userCount);
});

test('register laboratory action rolls back everything when catalog seeding fails', function () {
    $plan = onboardingPlan('basic');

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

    expect(fn () => app(RegisterLaboratory::class)->handle(
        'Kabul Central Laboratory',
        'Owner Name',
        'owner@example.test',
        'secret-password',
        $plan,
        UserRole::Doctor,
    ))->toThrow(RuntimeException::class, 'Starter catalog failed.');

    expect(Tenant::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0)
        ->and(DB::table('test_categories')->count())->toBe(0)
        ->and(DB::table('lab_tests')->count())->toBe(0)
        ->and(app(TenantContext::class)->hasTenant())->toBeFalse();
});
