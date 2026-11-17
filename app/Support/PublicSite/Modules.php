<?php

namespace App\Support\PublicSite;

use App\Settings\FeatureSettings;
use Illuminate\Support\Facades\Route;

/**
 * Whether a later-phase module is available on the public site (contract §2.4, §4.4): its feature flag is on AND
 * `asr.public_site.module_routes.<feature>` names a registered route. Phase 3 maps every module to null, so every
 * module is "coming soon"; each module phase fills its route name. Stateless (static helpers).
 */
final class Modules
{
    /**
     * Modules that may appear in the public navigation (`site.module_nav`), in display order.
     *
     * @var list<string>
     */
    public const array NAV = [
        'community', 'events', 'initiatives', 'projects', 'incubator', 'talents', 'academy', 'partners', 'news',
        'agreements', 'announcements',
    ];

    public static function available(string $feature): bool
    {
        $route = self::routeName($feature);

        if ($route === null || ! Route::has($route)) {
            return false;
        }

        // Modules without a feature flag (the academy) count as switched on once their route exists.
        if (! in_array($feature, FeatureSettings::FEATURES, true)) {
            return true;
        }

        $settings = FeatureSettings::resolveSafely();

        return $settings !== null
            ? $settings->enabled($feature)
            : (bool) (FeatureSettings::defaults()[$feature] ?? false);
    }

    /**
     * The route name configured for a module, or null.
     */
    public static function routeName(string $feature): ?string
    {
        $route = config("asr.public_site.module_routes.{$feature}");

        return is_string($route) && $route !== '' ? $route : null;
    }

    /**
     * Availability of every known module (feature => bool).
     *
     * @return array<string, bool>
     */
    public static function all(): array
    {
        $routes = config('asr.public_site.module_routes', []);
        $features = array_values(array_unique([...self::NAV, ...array_map(strval(...), is_array($routes) ? array_keys($routes) : [])]));
        $availability = [];

        foreach ($features as $feature) {
            $availability[$feature] = self::available($feature);
        }

        return $availability;
    }
}
