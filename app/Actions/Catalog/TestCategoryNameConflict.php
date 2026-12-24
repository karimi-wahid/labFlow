<?php

namespace App\Actions\Catalog;

use App\Rules\UniqueTestCategoryName;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

final class TestCategoryNameConflict
{
    /**
     * Run a category write, turning a duplicate-name database error into the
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
                'name' => __(UniqueTestCategoryName::MESSAGE, ['attribute' => __('category name')]),
            ]);
        }
    }
}
