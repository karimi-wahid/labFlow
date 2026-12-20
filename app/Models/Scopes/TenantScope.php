<?php

namespace App\Models\Scopes;

use App\Exceptions\Tenancy\TenantNotResolvedException;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * @implements Scope<Model>
 */
class TenantScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = app(TenantContext::class)->tenantId();

        if ($tenantId === null) {
            throw TenantNotResolvedException::forModel($model);
        }

        $builder->where($model->qualifyColumn('tenant_id'), $tenantId);
    }
}
