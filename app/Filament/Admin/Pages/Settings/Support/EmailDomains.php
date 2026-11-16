<?php

namespace App\Filament\Admin\Pages\Settings\Support;

/**
 * Normalisation and validation of the e-mail domains allowed to register (RegistrationSettings).
 *
 * Domains are stored lowercase, without a leading "@", once each. RegistrationSettings::allowsEmail()
 * compares the part after "@" with them exactly, so a subdomain must be listed on its own.
 */
final class EmailDomains
{
    /**
     * Dot-separated labels (letters, digits, inner hyphens, at most 63 characters each) ending with an
     * alphabetic or punycode top-level domain, 253 characters at most.
     */
    private const string PATTERN = '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{1,59})$/';

    /**
     * The domain as stored: trimmed, without a leading "@", lowercase.
     */
    public static function normalize(string $domain): string
    {
        return strtolower(ltrim(trim($domain), '@'));
    }

    /**
     * Whether the value is a host name that can follow "@" in an e-mail address (case and a leading "@" are ignored).
     */
    public static function isValid(string $domain): bool
    {
        return preg_match(self::PATTERN, self::normalize($domain)) === 1;
    }

    /**
     * Normalised, non-empty, unique domains in their original order.
     *
     * @param  array<mixed>  $domains
     * @return list<string>
     */
    public static function normalizeList(array $domains): array
    {
        $normalized = [];

        foreach ($domains as $domain) {
            if (! is_string($domain)) {
                continue;
            }

            $domain = self::normalize($domain);

            if ($domain !== '' && ! in_array($domain, $normalized, true)) {
                $normalized[] = $domain;
            }
        }

        return $normalized;
    }
}
