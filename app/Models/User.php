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
            static::ensureOwnerRoleIsOnSoloPlan($user);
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
     * The Owner role is only valid for a user of a tenant on the Solo plan (§3).
     */
    protected static function ensureOwnerRoleIsOnSoloPlan(User $user): void
    {
        if ($user->role !== UserRole::Owner || ! $user->isDirty(['role', 'tenant_id'])) {
            return;
        }

        $plan = Tenant::query()->with('plan')->find($user->tenant_id)?->plan;

        if ($plan === null || ! $plan->allowsRole(UserRole::Owner)) {
            throw PlanRoleNotAllowedException::forRole(UserRole::Owner);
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
