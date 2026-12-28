<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantOwnership;

class OrderPolicy
{
    use ChecksTenantOwnership;

    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::OrdersView);
    }

    public function view(User $user, Order $order): bool
    {
        return $this->withinTenant($user, $order)
            && $user->hasPermission(Permission::OrdersView);
    }

    /**
     * Open the order's lab report; whether a report exists yet is the caller's check.
     */
    public function viewReport(User $user, Order $order): bool
    {
        return $this->withinTenant($user, $order)
            && $user->hasPermission(Permission::ReportsView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::OrdersCreate);
    }

    public function update(User $user, Order $order): bool
    {
        return $this->withinTenant($user, $order)
            && $user->hasPermission(Permission::OrdersUpdate);
    }

    public function cancel(User $user, Order $order): bool
    {
        return $this->withinTenant($user, $order)
            && $user->hasPermission(Permission::OrdersCancel);
    }

    /**
     * Clinical records are never hard-deleted (§5.3 R20).
     */
    public function delete(User $user, Order $order): bool
    {
        return false;
    }
}
