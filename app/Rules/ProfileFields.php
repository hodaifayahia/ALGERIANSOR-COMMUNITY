<?php

namespace App\Rules;

use Illuminate\Support\Str;

/**
 * Field rules shared by the registration form, the profile page and the admin user form, so a value that one
 * of them accepts and stores is accepted again when the member or an administrator saves the other form:
 * names in Arabic and Latin script, student and staff numbers, the e-mail address, the bio and the skills.
 *
 * Phone numbers have their own rule (AlgerianPhoneNumber).
 */
class ProfileFields
{
    /**
     * Full name in Arabic script: Arabic letters, spaces, apostrophes, dots and dashes.
     */
    public const string NAME_AR_PATTERN = '/^[\p{Arabic}\s\'.\-]+$/u';

    /**
     * Full name in Latin script: Latin letters (accented ones included), spaces, apostrophes, dots and dashes.
     */
    public const string NAME_LATIN_PATTERN = '/^[\p{Latin}\s\'.\-]+$/u';

    public const int NAME_MAX_LENGTH = 150;

    /**
     * Student and staff numbers, checked after normalizeIdentifier(): 2 to 32 Latin letters, digits, dashes or slashes.
     */
    public const string IDENTIFIER_PATTERN = '/^[A-Za-z0-9\/\-]{2,32}$/';

    public const int IDENTIFIER_MAX_LENGTH = 32;

    public const int BIO_MAX_LENGTH = 1000;

    /**
     * Length of one skill; the number of skills is `asr.registration.max_skills`.
     */
    public const int SKILL_MAX_LENGTH = 60;

    /**
     * The e-mail address as it is stored and used to sign in: trimmed and lowercased, like the registration
     * form and Fortify's sign-in (`fortify.lowercase_usernames`).
     */
    public static function normalizeEmail(mixed $email): mixed
    {
        return is_string($email) ? Str::lower(trim($email)) : $email;
    }

    /**
     * A student or staff number as the registration form stores it: without spaces, with Arabic-Indic digits
     * converted and letters upper-cased. Null when empty (the staff number is optional).
     */
    public static function normalizeIdentifier(mixed $identifier): ?string
    {
        if (is_int($identifier)) {
            $identifier = (string) $identifier;
        }

        if (! is_string($identifier)) {
            return null;
        }

        $identifier = Str::upper((string) preg_replace('/\s+/u', '', AlgerianPhoneNumber::normalizeDigits($identifier)));

        return $identifier !== '' ? $identifier : null;
    }
}
