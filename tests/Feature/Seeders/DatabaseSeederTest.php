<?php

use App\Models\LabTest;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TestCategory;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Artisan;

test('database seeder smoke test runs every seeder in testing without demo data', function () {
    $this->seed(DatabaseSeeder::class);

    $testUser = User::query()->where('email', 'test@example.com')->sole();
    $tenant = $testUser->tenant;

    expect(Plan::query()->count())->toBe(4)
        ->and(Tenant::query()->count())->toBe(1)
        ->and($tenant->plan->slug)->toBe('solo');

    TenantContext::run($tenant, function (): void {
        expect(TestCategory::query()->count())->toBe(7)
            ->and(LabTest::query()->count())->toBe(19);
    });

    $this->seed(DatabaseSeeder::class);

    expect(Plan::query()->count())->toBe(4)
        ->and(Tenant::query()->count())->toBe(1)
        ->and(User::query()->where('email', 'test@example.com')->count())->toBe(1);
});

test('database seeder smoke test runs all seeders in local and prints credentials', function () {
    $originalEnvironment = app()['env'];
    app()['env'] = 'local';

    try {
        $exitCode = Artisan::call('db:seed', ['--class' => DatabaseSeeder::class]);
        $output = Artisan::output();
    } finally {
        app()['env'] = $originalEnvironment;
    }

    expect($exitCode)->toBe(0)
        ->and($output)->toContain('Local demo accounts are ready')
        ->and($output)->toContain('owner@demo-solo.test')
        ->and(Plan::query()->count())->toBe(4)
        ->and(Tenant::query()->count())->toBe(5)
        ->and(Tenant::query()->whereIn('slug', ['demo-solo', 'demo-basic', 'demo-standard', 'demo-professional'])->count())->toBe(4)
        ->and(User::query()->where('email', 'test@example.com')->exists())->toBeTrue();
});

test('database seeder only seeds plans outside local and testing', function () {
    $originalEnvironment = app()['env'];
    app()['env'] = 'production';

    try {
        $exitCode = Artisan::call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);
    } finally {
        app()['env'] = $originalEnvironment;
    }

    expect($exitCode)->toBe(0)
        ->and(Plan::query()->count())->toBe(4)
        ->and(Tenant::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0);
});
