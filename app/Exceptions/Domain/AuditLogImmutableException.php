<?php

namespace App\Exceptions\Domain;

use App\Models\AuditLog;
use RuntimeException;

class AuditLogImmutableException extends RuntimeException
{
    public static function cannotUpdate(AuditLog $auditLog): self
    {
        return new self(sprintf(
            'Audit log [%d] is append-only and cannot be updated.',
            $auditLog->getKey(),
        ));
    }

    public static function cannotDelete(AuditLog $auditLog): self
    {
        return new self(sprintf(
            'Audit log [%d] is append-only and cannot be deleted.',
            $auditLog->getKey(),
        ));
    }

    public static function bulkUpdateAttempted(): self
    {
        return new self('Audit logs are append-only and cannot be updated.');
    }

    public static function bulkDeleteAttempted(): self
    {
        return new self('Audit logs are append-only and cannot be deleted.');
    }
}
