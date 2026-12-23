<?php

namespace App\Rules;

use App\Support\Billing\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;
use InvalidArgumentException;

class MoneyAmount implements ValidationRule
{
    public function __construct(
        private readonly bool $allowZero = true,
        private readonly ?int $maxMinor = null,
    ) {
        if ($this->maxMinor !== null && $this->maxMinor < 0) {
            throw new InvalidArgumentException('The maximum AFN amount cannot be negative.');
        }
    }

    public static function positive(?int $maxMinor = null): self
    {
        return new self(allowZero: false, maxMinor: $maxMinor);
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            $fail('The :attribute must be an AFN amount.')->translate();

            return;
        }

        try {
            $minor = Money::toMinor($value);
        } catch (InvalidArgumentException) {
            $fail('The :attribute must be a valid AFN amount with at most two decimal places.')->translate();

            return;
        }

        if ($minor < 0) {
            $fail('The :attribute must not be negative.')->translate();

            return;
        }

        if (! $this->allowZero && $minor === 0) {
            $fail('The :attribute must be greater than zero.')->translate();

            return;
        }

        if ($this->maxMinor !== null && $minor > $this->maxMinor) {
            $fail('The :attribute must not exceed :max.')->translate(['max' => Money::format($this->maxMinor)]);
        }
    }
}
