<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\TestCategory;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantOwnership;

class TestCategoryPolicy
{
    use ChecksTenantOwnership;

    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::CatalogManage);
    }

    public function view(User $user, TestCategory $testCategory): bool
    {
        return $this->withinTenant($user, $testCategory)
            && $user->hasPermission(Permission::CatalogManage);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::CatalogManage);
    }

    public function update(User $user, TestCategory $testCategory): bool
    {
        return $this->withinTenant($user, $testCategory)
            && $user->hasPermission(Permission::CatalogManage);
    }

    public function delete(User $user, TestCategory $testCategory): bool
    {
        return $this->withinTenant($user, $testCategory)
            && $user->hasPermission(Permission::CatalogManage);
    }
}
