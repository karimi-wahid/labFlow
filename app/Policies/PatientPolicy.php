<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Patient;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantOwnership;

class PatientPolicy
{
    use ChecksTenantOwnership;

    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::PatientsView);
    }

    public function view(User $user, Patient $patient): bool
    {
        return $this->withinTenant($user, $patient)
            && $user->hasPermission(Permission::PatientsView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::PatientsCreate);
    }

    public function update(User $user, Patient $patient): bool
    {
        return $this->withinTenant($user, $patient)
            && $user->hasPermission(Permission::PatientsUpdate);
    }

    /**
     * Clinical records are never hard-deleted (§5.3 R20).
     */
    public function delete(User $user, Patient $patient): bool
    {
        return false;
    }
}
