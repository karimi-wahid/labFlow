<?php

namespace App\Actions\Team;

use App\Enums\UserRole;
use App\Exceptions\Domain\PlanRoleNotAllowedException;
use App\Exceptions\Domain\SeatLimitReachedException;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateUser
{
    /**
     * Create an active tenant user after enforcing the plan's role and seat entitlements (E2, E3, E8).
     */
    public function handle(Tenant $tenant, string $name, string $email, string $password, UserRole $role): User
    {
        return DB::transaction(function () use ($tenant, $name, $email, $password, $role): User {
            $lockedTenant = Tenant::query()->with('plan')->lockForUpdate()->findOrFail($tenant->id);

            if (! $lockedTenant->plan->allowsRole($role)) {
                throw PlanRoleNotAllowedException::forRole($role);
            }

            if (! $lockedTenant->canAddUser()) {
                throw SeatLimitReachedException::forTenant($lockedTenant);
            }

            $user = new User;
            $user->name = $name;
            $user->email = $email;
            $user->password = $password;
            $user->tenant_id = $lockedTenant->id;
            $user->role = $role;
            $user->is_owner = false;
            $user->is_active = true;
            $user->save();

            return $user;
        });
    }
}
