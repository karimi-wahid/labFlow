<?php

namespace App\Exceptions\Domain;

use App\Models\Tenant;
use RuntimeException;

class SeatLimitReachedException extends RuntimeException
{
    public static function forTenant(Tenant $tenant): self
    {
        $plan = $tenant->plan;

        if ($plan->isSolo()) {
            return new self('Solo laboratories cannot add users. Upgrade the plan to add staff.');
        }

        return new self(sprintf(
            'The %s plan allows at most %d active user(s). Deactivate a user or upgrade the plan to add more.',
            $plan->name,
            $plan->max_users,
        ));
    }
}
