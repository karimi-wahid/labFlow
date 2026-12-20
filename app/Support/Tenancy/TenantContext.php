<?php

namespace App\Support\Tenancy;

use App\Models\Tenant;
use Closure;

class TenantContext
{
    private ?Tenant $tenant = null;

    public function setTenant(Tenant|int $tenant): void
    {
        $this->tenant = $tenant instanceof Tenant
            ? $tenant
            : Tenant::query()->findOrFail($tenant);
    }

    public function tenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function tenantId(): ?int
    {
        return $this->tenant?->getKey();
    }

    public function hasTenant(): bool
    {
        return $this->tenant !== null;
    }

    public function clear(): void
    {
        $this->tenant = null;
    }

    /**
     * Run a callback inside the given tenant context, restoring the previous context afterwards.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public static function run(Tenant|int $tenant, Closure $callback): mixed
    {
        $context = app(static::class);
        $previous = $context->tenant;

        $context->setTenant($tenant);

        try {
            return $callback();
        } finally {
            $context->tenant = $previous;
        }
    }
}
