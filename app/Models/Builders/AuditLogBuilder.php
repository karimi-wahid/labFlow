<?php

namespace App\Models\Builders;

use App\Exceptions\Domain\AuditLogImmutableException;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<AuditLog>
 */
class AuditLogBuilder extends Builder
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function update(array $values): int
    {
        throw AuditLogImmutableException::bulkUpdateAttempted();
    }

    /**
     * @param  array<int, array<string, mixed>>  $values
     * @param  array<int, string>|string  $uniqueBy
     * @param  array<int, string>|null  $update
     */
    public function upsert(array $values, $uniqueBy, $update = null): int
    {
        throw AuditLogImmutableException::bulkUpdateAttempted();
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public function increment($column, $amount = 1, array $extra = []): int
    {
        throw AuditLogImmutableException::bulkUpdateAttempted();
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public function decrement($column, $amount = 1, array $extra = []): int
    {
        throw AuditLogImmutableException::bulkUpdateAttempted();
    }

    public function delete(): int
    {
        throw AuditLogImmutableException::bulkDeleteAttempted();
    }

    public function forceDelete(): int
    {
        throw AuditLogImmutableException::bulkDeleteAttempted();
    }

    public function truncate(): never
    {
        throw AuditLogImmutableException::bulkDeleteAttempted();
    }
}
