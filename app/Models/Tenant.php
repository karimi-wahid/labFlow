<?php

namespace App\Models;

use App\Enums\TenantStatus;
use App\Enums\UserRole;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $plan_id
 * @property string $name
 * @property string $slug
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $email
 * @property string|null $logo_path
 * @property string|null $report_footer
 * @property string|null $pathologist_name
 * @property string|null $pathologist_title
 * @property string|null $signature_path
 * @property string $timezone
 * @property string $currency
 * @property Carbon|null $plan_started_at
 * @property Carbon|null $plan_expires_at
 * @property TenantStatus $status
 * @property array<string, mixed>|null $settings
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'plan_id',
    'name',
    'slug',
    'phone',
    'address',
    'email',
    'logo_path',
    'report_footer',
    'pathologist_name',
    'pathologist_title',
    'signature_path',
    'timezone',
    'currency',
    'plan_started_at',
    'plan_expires_at',
    'status',
    'settings',
])]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    /**
     * Default values for new laboratories, matching the column defaults.
     *
     * @var array<string, string>
     */
    protected $attributes = [
        'timezone' => 'Asia/Kabul',
        'currency' => 'AFN',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'plan_started_at' => 'datetime',
            'plan_expires_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Patient, $this>
     */
    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Number of active users occupying seats on the tenant's plan (E1).
     */
    public function activeUsersCount(): int
    {
        return $this->users()->where('is_active', true)->count();
    }

    /**
     * Determine whether the tenant may add another active user (E3, E4).
     */
    public function canAddUser(): bool
    {
        $plan = $this->plan;

        if ($plan->isSolo()) {
            return false;
        }

        return $this->activeUsersCount() < $plan->max_users;
    }

    /**
     * Roles users of this tenant may hold, based on its plan (E2).
     *
     * @return array<int, UserRole>
     */
    public function allowedRoles(): array
    {
        return UserRole::assignableForPlan($this->plan);
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * @return HasMany<TestCategory, $this>
     */
    public function testCategories(): HasMany
    {
        return $this->hasMany(TestCategory::class);
    }

    /**
     * @return HasMany<LabTest, $this>
     */
    public function labTests(): HasMany
    {
        return $this->hasMany(LabTest::class);
    }
}
