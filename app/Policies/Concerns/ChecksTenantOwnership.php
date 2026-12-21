<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait ChecksTenantOwnership
{
    /**
     * Determine whether the record belongs to the user's tenant.
     *
     * The tenant scope already hides other tenants' records; this keeps policies safe on their own.
     */
    protected function withinTenant(User $user, Model $record): bool
    {
        return $user->tenant_id !== null
            && $user->tenant_id === $record->getAttribute('tenant_id');
    }
}
