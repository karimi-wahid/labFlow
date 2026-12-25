<?php

namespace App\Support\Billing;

use InvalidArgumentException;

class Money
{
    public const string CURRENCY = 'AFN';

    public const int MINOR_UNITS_PER_MAJOR = 100;

    public const int DECIMALS = 2;

    /**
     * Format integer minor units as a human-readable AFN amount.
     *
     * Whole amounts omit decimals; fractional amounts always show two.
     */
    public static function format(int $minor): string
    {
        $isNegative = $minor < 0;
        $whole = abs(intdiv($minor, self::MINOR_UNITS_PER_MAJOR));
        $fraction = abs($minor % self::MINOR_UNITS_PER_MAJOR);

        $grouped = strrev(implode(',', str_split(strrev((string) $whole), 3)));

        $formatted = self::CURRENCY.' '.$grouped;

        if ($fraction !== 0) {
            $formatted .= sprintf('.%02d', $fraction);
        }

        return $isNegative ? '-'.$formatted : $formatted;
    }

    /**
     * Render integer minor units as a plain major-unit amount for form inputs.
     *
     * The result has no currency or grouping and round-trips through
     * `toMinor()`: whole amounts omit decimals, fractional amounts show two.
     */
    public static function toMajorString(int $minor): string
    {
        $whole = abs(intdiv($minor, self::MINOR_UNITS_PER_MAJOR));
        $fraction = abs($minor % self::MINOR_UNITS_PER_MAJOR);

        $amount = $fraction === 0
            ? (string) $whole
            : sprintf('%d.%02d', $whole, $fraction);

        return $minor < 0 ? '-'.$amount : $amount;
    }

    /**
     * Calculate a percentage of a non-negative minor-unit amount, rounded half-up.
     */
    public static function percentageOf(int $minor, int $percentage): int
    {
        if ($minor < 0) {
            throw new InvalidArgumentException('Percentage calculations require a non-negative AFN amount.');
        }

        if ($percentage < 0 || $percentage > 100) {
            throw new InvalidArgumentException('The percentage must be between 0 and 100.');
        }

        $whole = intdiv($minor, self::MINOR_UNITS_PER_MAJOR);
        $remainder = $minor % self::MINOR_UNITS_PER_MAJOR;

        return $whole * $percentage + intdiv($remainder * $percentage + 50, self::MINOR_UNITS_PER_MAJOR);
    }

    /**
     * Parse a major-unit AFN amount into integer minor units without float arithmetic.
     *
     * Floats (JSON numbers from the client) are converted to their shortest
     * round-trip string and parsed as text, so `1250.5` is accepted while
     * `0.30000000000000004` or `1.0E+20` are rejected rather than rounded.
     * `var_export()` is used because a `(string)` cast honours the `precision`
     * ini setting and would silently round.
     *
     * @throws InvalidArgumentException
     */
    public static function toMinor(string|int|float $major): int
    {
        if (is_float($major)) {
            $major = var_export($major, true);
        }

        if (is_int($major)) {
            if ($major > intdiv(PHP_INT_MAX, self::MINOR_UNITS_PER_MAJOR)
                || $major < intdiv(PHP_INT_MIN, self::MINOR_UNITS_PER_MAJOR)) {
                throw new InvalidArgumentException('The AFN amount is too large.');
            }

            return $major * self::MINOR_UNITS_PER_MAJOR;
        }

        $value = trim($major);

        if (preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/', $value, $matches) !== 1) {
            throw new InvalidArgumentException('The AFN amount must be a number with at most two decimal places.');
        }

        $negative = $matches[1] === '-';
        $wholeDigits = ltrim($matches[2], '0');
        $wholeDigits = $wholeDigits === '' ? '0' : $wholeDigits;
        $fractionDigits = str_pad($matches[3] ?? '', self::DECIMALS, '0', STR_PAD_RIGHT);

        $minorDigits = ltrim($wholeDigits.$fractionDigits, '0');
        $minorDigits = $minorDigits === '' ? '0' : $minorDigits;
        $limit = (string) PHP_INT_MAX;

        if (strlen($minorDigits) > strlen($limit)
            || (strlen($minorDigits) === strlen($limit) && strcmp($minorDigits, $limit) > 0)) {
            throw new InvalidArgumentException('The AFN amount is too large.');
        }

        $minor = (int) $minorDigits;

        return $negative && $minor !== 0 ? -$minor : $minor;
    }
}
