<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property int $max_users
 * @property array<int, string> $allowed_roles
 * @property int $monthly_price_minor
 * @property array<string, mixed>|null $features
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['slug', 'name', 'max_users', 'allowed_roles', 'monthly_price_minor', 'features', 'is_active', 'sort_order'])]
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    /**
     * The slug of the single-user plan, the only plan that allows the Owner role (§3).
     */
    public const SOLO_SLUG = 'solo';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_users' => 'integer',
            'allowed_roles' => 'array',
            'monthly_price_minor' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function isSolo(): bool
    {
        return $this->slug === self::SOLO_SLUG;
    }

    /**
     * Determine whether users on this plan may hold the given role.
     *
     * The Owner role belongs to the Solo plan only, even if another plan lists it;
     * every other role must be listed in the plan's allowed_roles.
     */
    public function allowsRole(UserRole $role): bool
    {
        if ($role === UserRole::Owner) {
            return $this->isSolo();
        }

        return in_array($role->value, $this->allowed_roles ?? [], true);
    }

    /**
     * @return HasMany<Tenant, $this>
     */
    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }
}
