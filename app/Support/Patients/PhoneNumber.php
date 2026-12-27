<?php

namespace App\Support\Patients;

class PhoneNumber
{
    /**
     * Normalize an Afghan or international phone number to E.164.
     *
     * Local Afghan numbers such as 070 000 0001 are converted to +93700000001.
     * Separators (spaces, dashes, dots and parentheses) are accepted; anything
     * else that does not resolve to a valid E.164 number returns null.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $compact = preg_replace('/[\s().-]+/', '', trim($value));

        if ($compact === null || $compact === '' || preg_match('/^\+?\d+$/', $compact) !== 1) {
            return null;
        }

        if (str_starts_with($compact, '+') || str_starts_with($compact, '00')) {
            $digits = str_starts_with($compact, '+')
                ? substr($compact, 1)
                : substr($compact, 2);

            if ($digits === '' || $digits[0] === '0') {
                return null;
            }

            if (str_starts_with($digits, '93')) {
                return self::normalizeAfghanNational(substr($digits, 2));
            }

            $candidate = '+'.$digits;

            return preg_match('/^\+[1-9]\d{7,14}$/', $candidate) === 1
                ? $candidate
                : null;
        }

        if (str_starts_with($compact, '0')) {
            return self::normalizeAfghanNational(substr($compact, 1));
        }

        if (str_starts_with($compact, '93')) {
            return self::normalizeAfghanNational(substr($compact, 2));
        }

        return null;
    }

    private static function normalizeAfghanNational(string $national): ?string
    {
        if (str_starts_with($national, '0')) {
            $national = substr($national, 1);
        }

        if (preg_match('/^[1-9]\d{8}$/', $national) !== 1) {
            return null;
        }

        return '+93'.$national;
    }
}
