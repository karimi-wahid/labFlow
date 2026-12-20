<?php

namespace App\Exceptions\Tenancy;

use RuntimeException;

class CrossTenantWriteException extends RuntimeException
{
    public static function forModel(string $model, int $contextTenantId, int $modelTenantId): self
    {
        return new self(sprintf(
            'Refusing cross-tenant write on [%s]: model belongs to tenant [%d] but the active tenant context is [%d].',
            $model,
            $modelTenantId,
            $contextTenantId,
        ));
    }

    public static function tenantReassignment(string $model): self
    {
        return new self(sprintf(
            'The tenant_id of [%s] cannot be changed after creation.',
            $model,
        ));
    }
}
