<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Plans are reference data and are seeded everywhere. The test account and
     * starter-catalog backfill are for local and testing only: they rely on
     * dev-only factories, create a well-known login, and would restore starter
     * tests that real laboratories deleted.
     */
    public function run(): void
    {
        $this->call(PlanSeeder::class);

        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        if (! User::query()->where('email', 'test@example.com')->exists()) {
            User::factory()->owner()->create([
                'tenant_id' => Tenant::factory()->solo()->create(['name' => 'Test Laboratory'])->id,
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }

        $this->call(StarterCatalogSeeder::class);
        $this->call(DemoSeeder::class);
    }
}
