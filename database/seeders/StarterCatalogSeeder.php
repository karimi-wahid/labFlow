<?php

namespace Database\Seeders;

use App\Actions\Catalog\ApplyStarterCatalog;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class StarterCatalogSeeder extends Seeder
{
    public function __construct(private readonly ApplyStarterCatalog $applyStarterCatalog) {}

    /**
     * Apply the starter catalog to every laboratory that is missing it.
     *
     * The underlying action is idempotent: existing tests, components and
     * ranges are left untouched and only missing starter tests are added back.
     */
    public function run(): void
    {
        foreach (Tenant::query()->orderBy('id')->cursor() as $tenant) {
            $this->applyStarterCatalog->handle($tenant);
        }
    }
}
