<?php

namespace App\Exceptions\Tenancy;

use RuntimeException;

class PlatformAdminTenantException extends RuntimeException
{
    public static function assignedToTenant(): self
    {
        return new self('A platform admin cannot belong to a tenant.');
    }
}
