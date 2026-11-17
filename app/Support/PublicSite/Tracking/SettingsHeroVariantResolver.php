<?php

namespace App\Support\PublicSite\Tracking;

use App\Enums\HeroExperimentMode;
use App\Settings\PublicSiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Chooses the hero variant of a home page view (contract §7.4).
 *
 * - `single` mode: the active variant of the public site settings for everyone.
 * - `split` mode: with analytics consent, the variant remembered in the `asr_hv` cookie (30 days), or a fresh 50/50
 *   draw that is then remembered; without consent, a fresh draw on every page view and no cookie.
 */
class SettingsHeroVariantResolver implements HeroVariantResolver
{
    public const array VARIANTS = ['a', 'b'];

    public function resolve(Request $request): string
    {
        $mode = HeroExperimentMode::tryFrom((string) PublicSiteSettings::valueOrDefault('hero_experiment_mode')) ?? HeroExperimentMode::Single;

        if ($mode === HeroExperimentMode::Single) {
            $variant = PublicSiteSettings::valueOrDefault('hero_active_variant');

            return in_array($variant, self::VARIANTS, true) ? $variant : 'a';
        }

        if (! AnalyticsConsent::granted($request)) {
            return $this->draw();
        }

        $name = (string) config('asr.tracking.variant_cookie', 'asr_hv');
        $remembered = $request->cookies->get($name);

        if (is_string($remembered) && in_array($remembered, self::VARIANTS, true)) {
            return $remembered;
        }

        $variant = $this->draw();

        Cookie::queue(Cookie::make(
            $name,
            $variant,
            (int) config('asr.tracking.variant_cookie_days', 30) * 24 * 60,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        ));

        return $variant;
    }

    protected function draw(): string
    {
        return random_int(0, 1) === 0 ? 'a' : 'b';
    }
}
