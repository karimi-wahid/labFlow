<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Entitlements reserved for future plan features (§3). All plans currently
     * include the full clinical workflow, so every flag starts off.
     *
     * @var array<string, bool>
     */
    private const DEFAULT_FEATURES = [
        'sms_alerts' => false,
        'multi_branch' => false,
        'api_access' => false,
    ];

    /**
     * Subscription plans from §3. Prices are 0 until the pricing decision (#5)
     * is confirmed; a price of 0 means "to be decided", not free.
     *
     * @var array<int, array{
     *     slug: string,
     *     name: string,
     *     max_users: int,
     *     allowed_roles: array<int, string>,
     *     monthly_price_minor: int,
     *     features: array<string, bool>,
     *     sort_order: int,
     * }>
     */
    private const PLANS = [
        [
            'slug' => 'solo',
            'name' => 'Solo',
            'max_users' => 1,
            'allowed_roles' => [UserRole::Owner->value],
            'monthly_price_minor' => 0,
            'features' => self::DEFAULT_FEATURES,
            'sort_order' => 1,
        ],
        [
            'slug' => 'basic',
            'name' => 'Basic',
            'max_users' => 2,
            'allowed_roles' => [
                UserRole::Doctor->value,
                UserRole::LabTechnician->value,
            ],
            'monthly_price_minor' => 0,
            'features' => self::DEFAULT_FEATURES,
            'sort_order' => 2,
        ],
        [
            'slug' => 'standard',
            'name' => 'Standard',
            'max_users' => 3,
            'allowed_roles' => [
                UserRole::Doctor->value,
                UserRole::Receptionist->value,
                UserRole::LabTechnician->value,
            ],
            'monthly_price_minor' => 0,
            'features' => self::DEFAULT_FEATURES,
            'sort_order' => 3,
        ],
        [
            'slug' => 'professional',
            'name' => 'Professional',
            'max_users' => 4,
            'allowed_roles' => [
                UserRole::Doctor->value,
                UserRole::Receptionist->value,
                UserRole::LabTechnician->value,
                UserRole::Manager->value,
            ],
            'monthly_price_minor' => 0,
            'features' => self::DEFAULT_FEATURES,
            'sort_order' => 4,
        ],
    ];

    /**
     * Create any missing subscription plan. Existing plans are left untouched so
     * that changes made by a platform admin survive later seeder runs.
     */
    public function run(): void
    {
        foreach (self::PLANS as $plan) {
            Plan::query()->firstOrCreate(
                ['slug' => $plan['slug']],
                [
                    ...$plan,
                    'is_active' => true,
                ],
            );
        }
    }
}
