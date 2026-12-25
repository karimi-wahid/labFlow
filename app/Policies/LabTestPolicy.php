<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\LabTest;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantOwnership;

class LabTestPolicy
{
    use ChecksTenantOwnership;

    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::CatalogManage);
    }

    public function view(User $user, LabTest $labTest): bool
    {
        return $this->withinTenant($user, $labTest)
            && $user->hasPermission(Permission::CatalogManage);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::CatalogManage);
    }

    public function update(User $user, LabTest $labTest): bool
    {
        return $this->withinTenant($user, $labTest)
            && $user->hasPermission(Permission::CatalogManage);
    }

    /**
     * Catalog tests are deactivated instead of deleted so historical orders keep
     * their referenced test records.
     */
    public function delete(User $user, LabTest $labTest): bool
    {
        return false;
    }
}
