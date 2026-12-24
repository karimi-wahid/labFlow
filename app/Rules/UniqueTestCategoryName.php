<?php

namespace App\Rules;

use App\Models\TestCategory;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class UniqueTestCategoryName implements ValidationRule
{
    public const string MESSAGE = 'The :attribute has already been taken.';

    public function __construct(private readonly ?int $ignoreCategoryId = null) {}

    /**
     * Run the validation rule.
     *
     * Category names are compared case-insensitively within the active tenant.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $query = TestCategory::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($value)]);

        if ($this->ignoreCategoryId !== null) {
            $query->whereKeyNot($this->ignoreCategoryId);
        }

        if ($query->exists()) {
            $fail(self::MESSAGE)->translate();
        }
    }
}
