<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Exceptions\Domain\PlanRoleNotAllowedException;
use App\Exceptions\Tenancy\PlatformAdminTenantException;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $tenant_id
 * @property bool $is_platform_admin
 * @property UserRole|null $role
 * @property bool $is_owner
 * @property bool $is_active
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            static::ensurePlatformAdminStaysOutsideTenants($user);
            static::ensureRoleIsAllowedOnPlan($user);
        });
    }

    /**
     * Platform admins belong to no tenant and hold no tenant role or owner flag (rule R1).
     */
    protected static function ensurePlatformAdminStaysOutsideTenants(User $user): void
    {
        if (! $user->is_platform_admin) {
            return;
        }

        if ($user->tenant_id !== null) {
            throw PlatformAdminTenantException::assignedToTenant();
        }

        if ($user->role !== null || $user->is_owner) {
            throw PlatformAdminTenantException::holdsTenantRole();
        }
    }

    /**
     * A user's role must be allowed by their tenant's plan (§3 E2).
     */
    protected static function ensureRoleIsAllowedOnPlan(User $user): void
    {
        if ($user->is_platform_admin || $user->role === null || ! $user->isDirty(['role', 'tenant_id'])) {
            return;
        }

        $plan = $user->tenant_id === null
            ? null
            : Tenant::query()->with('plan')->find($user->tenant_id)?->plan;

        if ($plan === null || ! $plan->allowsRole($user->role)) {
            throw PlanRoleNotAllowedException::forRole($user->role);
        }
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'tenant_id' => 'integer',
            'is_platform_admin' => 'boolean',
            'role' => UserRole::class,
            'is_owner' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Audit entries this user performed in the active tenant.
     *
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function isPlatformAdmin(): bool
    {
        return $this->is_platform_admin;
    }

    public function isOwner(): bool
    {
        return $this->is_owner;
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }

    /**
     * Every permission granted to the user by role and owner flag.
     *
     * Platform admins and users without a role have no tenant permissions.
     *
     * @return array<int, Permission>
     */
    public function permissions(): array
    {
        if ($this->is_platform_admin || $this->role === null) {
            return [];
        }

        $granted = [];

        foreach ($this->role->permissions() as $permission) {
            $granted[$permission->value] = $permission;
        }

        if ($this->is_owner) {
            foreach (Permission::ownerFlagAdditions() as $permission) {
                $granted[$permission->value] = $permission;
            }
        }

        return array_values($granted);
    }

    public function hasPermission(Permission|string $permission): bool
    {
        $resolved = $permission instanceof Permission
            ? $permission
            : Permission::tryFrom($permission);

        if ($resolved === null) {
            return false;
        }

        return in_array($resolved, $this->permissions(), true);
    }

    /**
     * @return array<int, string>
     */
    public function permissionValues(): array
    {
        return array_map(
            static fn (Permission $permission): string => $permission->value,
            $this->permissions(),
        );
    }
}
