<?php

namespace App\Exceptions\Domain;

use App\Enums\UserRole;
use RuntimeException;

class PlanRoleNotAllowedException extends RuntimeException
{
    public static function forRole(UserRole $role): self
    {
        return new self(sprintf(
            'The [%s] role is not allowed on this laboratory\'s plan.',
            $role->value,
        ));
    }
}
