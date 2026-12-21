<?php

namespace App\Actions\Team;

use App\Exceptions\Domain\PlanRoleNotAllowedException;
use App\Exceptions\Domain\SeatLimitReachedException;
use App\Exceptions\Domain\UserCannotBeReactivatedException;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReactivateUser
{
    /**
     * Reactivate a deactivated tenant user after re-checking role and seat entitlements (E8).
     */
    public function handle(User $user): User
    {
        return DB::transaction(function () use ($user): User {
            if ($user->is_active) {
                return $user;
            }

            if ($user->tenant_id === null) {
                throw UserCannotBeReactivatedException::withoutTenant();
            }

            $tenant = Tenant::query()
                ->with('plan')
                ->lockForUpdate()
                ->findOrFail($user->tenant_id);

            $role = $user->role;

            if ($role === null) {
                throw UserCannotBeReactivatedException::withoutRole();
            }

            if (! $tenant->plan->allowsRole($role)) {
                throw PlanRoleNotAllowedException::forRole($role);
            }

            if (! $tenant->canAddUser()) {
                throw SeatLimitReachedException::forTenant($tenant);
            }

            $user->is_active = true;
            $user->save();

            return $user;
        });
    }
}
