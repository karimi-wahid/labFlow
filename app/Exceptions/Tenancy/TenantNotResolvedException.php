<?php

namespace App\Exceptions\Tenancy;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class TenantNotResolvedException extends RuntimeException
{
    public static function forModel(Model $model): self
    {
        return new self(sprintf(
            'Cannot access [%s] without an active tenant context.',
            $model::class,
        ));
    }
}
