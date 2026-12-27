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

    /**
     * A LIKE pattern that matches stored E.164 numbers for a full or partial phone search.
     *
     * Separators are ignored. Local numbers (070 099) and international ones
     * (+93 70 or 0093 70, with or without the trunk zero) match from the start
     * of the stored number; other digits match anywhere in it. Returns null
     * when the search is not phone-like. The pattern holds only "+", digits
     * and "%", so it needs no escaping.
     */
    public static function searchPattern(string $search): ?string
    {
        $compact = preg_replace('/[\s().-]+/', '', trim($search));

        if ($compact === null || preg_match('/^\+?\d+$/', $compact) !== 1) {
            return null;
        }

        if (str_starts_with($compact, '+') || str_starts_with($compact, '00')) {
            $digits = str_starts_with($compact, '+')
                ? substr($compact, 1)
                : substr($compact, 2);

            if (str_starts_with($digits, '930')) {
                $digits = '93'.substr($digits, 3);
            }

            return $digits === '' || $digits[0] === '0'
                ? null
                : '+'.$digits.'%';
        }

        if (str_starts_with($compact, '0')) {
            $national = substr($compact, 1);

            return $national === '' ? null : '+93'.$national.'%';
        }

        return '%'.$compact.'%';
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
