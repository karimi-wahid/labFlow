<?php

namespace App\Models\Concerns;

use App\Exceptions\Tenancy\CrossTenantWriteException;
use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin Model
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            $tenantId = app(TenantContext::class)->tenantId();

            if ($tenantId === null) {
                throw TenantNotResolvedException::forModel($model);
            }

            $givenTenantId = $model->getAttribute('tenant_id');

            if ($givenTenantId !== null && (int) $givenTenantId !== $tenantId) {
                throw CrossTenantWriteException::forModel(
                    $model::class,
                    $tenantId,
                    (int) $givenTenantId,
                );
            }

            $model->setAttribute('tenant_id', $tenantId);
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('tenant_id')) {
                throw CrossTenantWriteException::tenantReassignment($model::class);
            }

            static::ensureTenantContextMatches($model);
        });

        static::deleting(function (Model $model): void {
            static::ensureTenantContextMatches($model);
        });
    }

    /**
     * Cast tenant_id to an integer so strict comparisons do not depend on the database driver.
     */
    public function initializeBelongsToTenant(): void
    {
        $this->mergeCasts(['tenant_id' => 'integer']);
    }

    protected static function ensureTenantContextMatches(Model $model): void
    {
        $tenantId = app(TenantContext::class)->tenantId();

        if ($tenantId === null) {
            throw TenantNotResolvedException::forModel($model);
        }

        $modelTenantId = (int) $model->getAttribute('tenant_id');

        if ($modelTenantId !== $tenantId) {
            throw CrossTenantWriteException::forModel(
                $model::class,
                $tenantId,
                $modelTenantId,
            );
        }
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
