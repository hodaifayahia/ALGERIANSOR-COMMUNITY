<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An Algerian mobile number (05, 06 or 07 followed by 8 digits), written in the national format or with the
 * +213 / 00213 prefix. Spaces, dots, dashes and parentheses are ignored, and Arabic-Indic digits are accepted.
 *
 * Shared by the registration form, the profile page and the admin user form, so a number accepted in one
 * place is accepted everywhere. Numbers are stored in the national format (normalize()), e.g. 0661234567.
 */
class AlgerianPhoneNumber implements ValidationRule
{
    /**
     * A normalised Algerian mobile number.
     */
    public const string PATTERN = '/^0[567][0-9]{8}$/';

    /**
     * Arabic-Indic (U+0660–0669) and Extended Arabic-Indic (U+06F0–06F9) digits mapped to ASCII digits.
     */
    private const array DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    /**
     * The value with Arabic-Indic digits replaced by ASCII digits (typed on Arabic keyboards).
     */
    public static function normalizeDigits(string $value): string
    {
        return strtr($value, self::DIGITS);
    }

    /**
     * The number in the national format without separators (e.g. "0661234567"), or the cleaned input when it
     * is not a recognisable Algerian number.
     */
    public static function normalize(string $value): string
    {
        $number = (string) preg_replace('/[\s.\-()\/]+/u', '', self::normalizeDigits(trim($value)));

        foreach (['+213', '00213'] as $prefix) {
            if (str_starts_with($number, $prefix)) {
                return '0'.ltrim(substr($number, strlen($prefix)), '0');
            }
        }

        return $number;
    }

    /**
     * The normalised number, or null for an empty value (the field is optional everywhere).
     */
    public static function normalizeOrNull(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return self::normalize($value);
    }

    public static function isValid(string $value): bool
    {
        return preg_match(self::PATTERN, self::normalize($value)) === 1;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isValid($value)) {
            $fail('account.register.validation.phone_format')->translate();
        }
    }
}
