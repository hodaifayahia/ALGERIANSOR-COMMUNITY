<?php

namespace App\Support\PublicSite;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

/**
 * Localized public routes (contract P3-A, §4.1): Arabic unprefixed (`/about`, names as given), French under `/fr`
 * (`fr.<name>`), English under `/en` (`en.<name>`).
 *
 * Every route registered by the closure gets the route defaults `asr_public` (true) and `asr_locale` (the locale
 * code) and the middleware `public.locale:<code>`; the Arabic copy runs `public.preferred-locale` first, so a
 * visitor who chose French or English explicitly is sent to their version (the visit itself must not become an
 * "explicit" Arabic choice).
 */
final class LocalizedRoutes
{
    public const string PUBLIC_DEFAULT = 'asr_public';

    public const string LOCALE_DEFAULT = 'asr_locale';

    /**
     * Registers the closure's routes once per locale; the closure receives the Locale being registered.
     *
     * @param  Closure(Locale): void  $routes
     */
    public static function register(Closure $routes): void
    {
        foreach (Locale::cases() as $locale) {
            $before = self::routeIds();

            $attributes = ['middleware' => self::middlewareFor($locale)];

            if ($locale !== Locale::Ar) {
                $attributes['prefix'] = $locale->value;
                $attributes['as'] = $locale->value.'.';
            }

            RouteFacade::group($attributes, fn () => $routes($locale));

            foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
                if (! isset($before[spl_object_id($route)])) {
                    $route->defaults(self::PUBLIC_DEFAULT, true)->defaults(self::LOCALE_DEFAULT, $locale->value);
                }
            }
        }
    }

    /**
     * Whether the route is a localized public route.
     */
    public static function isPublicRoute(?Route $route): bool
    {
        return $route !== null && ($route->defaults[self::PUBLIC_DEFAULT] ?? false) === true;
    }

    /**
     * The locale of a localized public route, or null.
     */
    public static function localeOf(?Route $route): ?Locale
    {
        if (! self::isPublicRoute($route)) {
            return null;
        }

        $code = $route?->defaults[self::LOCALE_DEFAULT] ?? null;

        return is_string($code) ? Locale::tryFrom($code) : null;
    }

    /**
     * The route name without its locale prefix (`fr.about` → `about`), or null for an unnamed route.
     */
    public static function baseName(?Route $route): ?string
    {
        $name = $route?->getName();

        return $name === null ? null : self::stripLocalePrefix($name);
    }

    public static function stripLocalePrefix(string $name): string
    {
        foreach (Locale::cases() as $locale) {
            if ($locale !== Locale::Ar && str_starts_with($name, $locale->value.'.')) {
                return substr($name, strlen($locale->value) + 1);
            }
        }

        return $name;
    }

    /**
     * The localized public GET route matching a site-relative path, with its parameters bound on a copy (the shared
     * route objects of the collection are never mutated), or null.
     */
    public static function match(string $path): ?Route
    {
        $request = Request::create('/'.ltrim($path, '/'), 'GET');

        foreach (RouteFacade::getRoutes()->get('GET') as $route) {
            if (self::isPublicRoute($route) && $route->matches($request)) {
                $copy = clone $route;
                $copy->bind($request);

                return $copy;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private static function middlewareFor(Locale $locale): array
    {
        return $locale === Locale::Ar
            ? ['public.preferred-locale', 'public.locale:'.$locale->value]
            : ['public.locale:'.$locale->value];
    }

    /**
     * @return array<int, true>
     */
    private static function routeIds(): array
    {
        $ids = [];

        foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
            $ids[spl_object_id($route)] = true;
        }

        return $ids;
    }
}
