<?php

namespace App\Support\PublicSite;

use App\Settings\PublicSiteSettings;

/**
 * Environment-dependent behaviour of the public site (contract §2.4, P3-D, P3-E).
 *
 * - showcase: demo content from database/data/showcase only in `asr.public_site.showcase_environments` (local, demo);
 * - placeholders: raw `[TO FILL` text only in `asr.public_site.placeholder_environments` (local, testing), stripped
 *   everywhere else before locale fallback;
 * - indexable: search engines may index public pages (config `asr.public_site.indexable`, null = production only,
 *   AND the admin switch PublicSiteSettings.indexable).
 */
final class PublicSiteMode
{
    public static function showcaseEnabled(): bool
    {
        return app()->environment(self::environments('asr.public_site.showcase_environments', ['local', 'demo']));
    }

    public static function showsPlaceholders(): bool
    {
        return app()->environment(self::environments('asr.public_site.placeholder_environments', ['local', 'testing']));
    }

    public static function indexable(): bool
    {
        $configured = config('asr.public_site.indexable');
        $allowed = $configured === null ? self::isProduction() : (bool) $configured;

        return $allowed && (bool) PublicSiteSettings::valueOrDefault('indexable');
    }

    public static function isProduction(): bool
    {
        return app()->isProduction();
    }

    /**
     * @param  list<string>  $default
     * @return list<string>
     */
    private static function environments(string $key, array $default): array
    {
        $value = config($key, $default);

        return is_array($value) ? array_values(array_filter($value, is_string(...))) : $default;
    }
}
