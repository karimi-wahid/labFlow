<?php

namespace App\Actions\Catalog;

use App\Rules\UniqueLabTestCode;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

final class LabTestCodeConflict
{
    /**
     * Run a test-catalog write, turning a duplicate-code database error into the
     * same validation error the form shows.
     *
     * The form checks uniqueness first, but two simultaneous saves can both
     * pass that check; the unique index then rejects the second one.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $write
     * @return TResult
     *
     * @throws ValidationException
     */
    public static function guard(Closure $write): mixed
    {
        try {
            return $write();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'code' => __(UniqueLabTestCode::MESSAGE, ['attribute' => __('test code')]),
            ]);
        }
    }
}
