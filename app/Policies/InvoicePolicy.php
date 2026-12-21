<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Invoice;
use App\Models\User;
use App\Policies\Concerns\ChecksTenantOwnership;

class InvoicePolicy
{
    use ChecksTenantOwnership;

    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::InvoicesView);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->withinTenant($user, $invoice)
            && $user->hasPermission(Permission::InvoicesView);
    }

    public function discount(User $user, Invoice $invoice): bool
    {
        return $this->withinTenant($user, $invoice)
            && $user->hasPermission(Permission::InvoicesDiscount);
    }

    public function void(User $user, Invoice $invoice): bool
    {
        return $this->withinTenant($user, $invoice)
            && $user->hasPermission(Permission::InvoicesVoid);
    }

    public function recordPayment(User $user, Invoice $invoice): bool
    {
        return $this->withinTenant($user, $invoice)
            && $user->hasPermission(Permission::PaymentsRecord);
    }

    /**
     * Financial records are never hard-deleted; invoices are voided instead (§5.3 R20).
     */
    public function delete(User $user, Invoice $invoice): bool
    {
        return false;
    }
}
