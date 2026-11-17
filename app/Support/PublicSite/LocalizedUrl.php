<?php

namespace App\Support\PublicSite;

use App\Enums\LegalPageKey;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use Illuminate\Routing\Route;
use Illuminate\Support\Arr;

/**
 * URLs of the localized public pages (contract P3-A, §2.4). Stateless (static helpers).
 */
final class LocalizedUrl
{
    /**
     * The URL of a localized public route in a locale (default: the current one). `$name` is the Arabic (unprefixed)
     * route name; a prefixed name is accepted too.
     *
     * @param  array<string, mixed>  $params
     */
    public static function route(string $name, array $params = [], ?Locale $locale = null): string
    {
        return route(self::name($name, $locale ?? self::currentLocale()), $params);
    }

    /**
     * The route name of a localized route in a locale (`about` → `fr.about`).
     */
    public static function name(string $name, Locale $locale): string
    {
        $base = LocalizedRoutes::stripLocalePrefix($name);

        return $locale === Locale::Ar ? $base : $locale->value.'.'.$base;
    }

    public static function page(PublicPageKey $key, ?Locale $locale = null): string
    {
        return self::route($key->routeName(), [], $locale);
    }

    public static function legal(LegalPageKey $key, ?Locale $locale = null): string
    {
        return self::route($key->routeName(), [], $locale);
    }

    /**
     * The page in each locale plus `x-default` (the Arabic URL), for hreflang links and the language switcher.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, string>
     */
    public static function alternates(string $routeName, array $params = []): array
    {
        $alternates = [];

        foreach (Locale::cases() as $locale) {
            $alternates[$locale->value] = self::route($routeName, $params, $locale);
        }

        $alternates['x-default'] = $alternates[Locale::Ar->value];

        return $alternates;
    }

    /**
     * An admin-entered site-relative href in a locale: paths of localized public pages get the locale prefix
     * (`/about#team` → `/fr/about#team`); other paths (`/register`), anchors and absolute URLs are unchanged.
     */
    public static function localizeHref(string $href, Locale $locale): string
    {
        if (! str_starts_with($href, '/') || str_starts_with($href, '//')) {
            return $href;
        }

        $localized = self::localizePath($href, $locale, absolute: false);

        return $localized ?? $href;
    }

    /**
     * The same page in another locale (used by the language switcher); URLs that are not localized public pages are
     * returned unchanged. The query string and fragment are kept.
     */
    public static function swap(string $url, Locale $locale): string
    {
        $isRelative = str_starts_with($url, '/') && ! str_starts_with($url, '//');
        $localized = self::localizePath($url, $locale, absolute: ! $isRelative);

        return $localized ?? $url;
    }

    /**
     * The public route of the current request in another locale, or null when it is not a localized public route.
     */
    public static function forRoute(?Route $route, Locale $locale): ?string
    {
        if (! LocalizedRoutes::isPublicRoute($route) || $route === null) {
            return null;
        }

        $name = LocalizedRoutes::baseName($route);

        if ($name === null) {
            return null;
        }

        return self::route($name, Arr::only($route->parameters(), $route->parameterNames()), $locale);
    }

    private static function localizePath(string $url, Locale $locale, bool $absolute): ?string
    {
        $parts = parse_url($url);

        if (! is_array($parts)) {
            return null;
        }

        $route = LocalizedRoutes::match((string) ($parts['path'] ?? '/'));
        $target = self::forRoute($route, $locale);

        if ($target === null) {
            return null;
        }

        if (! $absolute) {
            $target = (string) (parse_url($target, PHP_URL_PATH) ?? '/');
        }

        if (isset($parts['query']) && $parts['query'] !== '') {
            $target .= '?'.$parts['query'];
        }

        if (isset($parts['fragment']) && $parts['fragment'] !== '') {
            $target .= '#'.$parts['fragment'];
        }

        return $target;
    }

    private static function currentLocale(): Locale
    {
        return Locale::tryFrom(app()->getLocale()) ?? Locale::default();
    }
}
