<?php

namespace App\Support\PublicSite;

/**
 * The `[TO FILL: …]` placeholder convention of the company-profile manifest (contract P3-E).
 *
 * Every free-text value seeded from the manifest that still waits for a real fact contains the token; typed fields
 * are seeded null instead. Public pages strip such leaves outside the placeholder environments
 * (PublicSiteMode::showsPlaceholders()), so a placeholder is never published.
 */
final class Placeholder
{
    public const string TOKEN = '[TO FILL';

    /**
     * Whether the value (a string or any nested array) contains the placeholder token.
     */
    public static function contains(mixed $value): bool
    {
        if (is_string($value)) {
            return str_contains($value, self::TOKEN);
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                if (self::contains($item)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The value with every string that contains the token replaced by null (recursively, keys kept).
     */
    public static function strip(mixed $value): mixed
    {
        if (is_string($value)) {
            return str_contains($value, self::TOKEN) ? null : $value;
        }

        if (is_array($value)) {
            return array_map(self::strip(...), $value);
        }

        return $value;
    }
}
