<?php

namespace App\Exceptions\Tenancy;

use RuntimeException;

class PlatformAdminTenantException extends RuntimeException
{
    public static function assignedToTenant(): self
    {
        return new self('A platform admin cannot belong to a tenant.');
    }

    public static function holdsTenantRole(): self
    {
        return new self('A platform admin cannot hold a tenant role or the owner flag.');
    }
}
