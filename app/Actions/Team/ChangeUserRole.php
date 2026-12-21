<?php

namespace App\Actions\Team;

use App\Enums\UserRole;
use App\Exceptions\Domain\PlanRoleNotAllowedException;
use App\Models\User;

class ChangeUserRole
{
    /**
     * Change a tenant user's role after enforcing the plan's allowed roles (E2, E8).
     */
    public function handle(User $user, UserRole $role): User
    {
        $tenant = $user->tenant()->with('plan')->first();

        if ($tenant === null || ! $tenant->plan->allowsRole($role)) {
            throw PlanRoleNotAllowedException::forRole($role);
        }

        $user->role = $role;
        $user->save();

        return $user;
    }
}
