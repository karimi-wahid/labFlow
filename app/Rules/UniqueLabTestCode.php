<?php

namespace App\Rules;

use App\Models\LabTest;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class UniqueLabTestCode implements ValidationRule
{
    public const string MESSAGE = 'The :attribute has already been taken.';

    public function __construct(private readonly ?int $ignoreLabTestId = null) {}

    /**
     * Run the validation rule.
     *
     * Test codes are stored uppercase and compared within the active tenant.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $code = mb_strtoupper(trim($value));

        $query = LabTest::query()
            ->whereRaw('LOWER(code) = ?', [mb_strtolower($code)]);

        if ($this->ignoreLabTestId !== null) {
            $query->whereKeyNot($this->ignoreLabTestId);
        }

        if ($query->exists()) {
            $fail(self::MESSAGE)->translate();
        }
    }
}
