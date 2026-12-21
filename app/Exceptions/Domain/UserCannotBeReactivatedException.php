<?php

namespace App\Exceptions\Domain;

use RuntimeException;

class UserCannotBeReactivatedException extends RuntimeException
{
    public static function withoutTenant(): self
    {
        return new self('A user without a laboratory cannot be reactivated.');
    }

    public static function withoutRole(): self
    {
        return new self('A user without a role cannot be reactivated on a laboratory plan.');
    }
}
