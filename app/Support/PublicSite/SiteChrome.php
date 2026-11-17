<?php

namespace App\Support\PublicSite;

use App\Enums\Locale;
use App\Models\AppRelease;
use App\Settings\FeatureSettings;
use App\Settings\PublicSiteSettings;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Tracking\AnalyticsConsent;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Cache;

/**
 * The shared Inertia prop `site` (contract §4.4): navigation, localized URLs, contact, social links, company and
 * university, footer texts, app availability, feature and module flags, analytics consent.
 *
 * The request-independent part is computed unrestricted (rule R1) and cached per locale and content version for
 * five minutes; `alternates`, `suggested_locale` and `analytics.consent` are computed per request.
 */
class SiteChrome
{
    public const int CACHE_SECONDS = 300;

    /**
     * Route names of the `site.urls` entries (Arabic names; localized per locale unless noted).
     *
     * @var array<string, string>
     */
    public const array URLS = [
        'home' => 'home',
        'about' => 'about',
        'app' => 'app',
        'for_students' => 'for-students',
        'for_teachers' => 'for-teachers',
        'for_partners' => 'for-partners',
        'impact' => 'impact',
        'media_kit' => 'media-kit',
        'contact' => 'contact',
        'privacy' => 'privacy',
        'terms' => 'terms',
        'cookies' => 'cookies',
        'fact_sheet' => 'media-kit.fact-sheet',
        'help' => 'help.index',
    ];

    /**
     * Header navigation entries, in display order.
     *
     * @var list<string>
     */
    public const array NAV = ['about', 'for_students', 'for_teachers', 'for_partners', 'impact', 'app', 'contact'];

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request, string $locale): array
    {
        $locale = Locale::tryFrom($locale) ?? Locale::default();

        $cached = Cache::remember(
            self::cacheKey($locale),
            self::CACHE_SECONDS,
            fn (): array => CurrentInstitution::instance()->runUnrestricted(fn (): array => $this->compute($locale)),
        );

        return [
            ...$cached,
            'alternates' => $this->alternates($request),
            'suggested_locale' => $this->suggestedLocale($request),
            'analytics' => [
                ...$cached['analytics'],
                'consent' => AnalyticsConsent::fromRequest($request),
            ],
        ];
    }

    public static function cacheKey(Locale $locale): string
    {
        return 'asr.site_chrome.'.ContentVersion::current().'.'.$locale->value;
    }

    /**
     * The cached, request-independent part.
     *
     * @return array<string, mixed>
     */
    protected function compute(Locale $locale): array
    {
        $code = $locale->value;
        $urls = [];

        foreach (self::URLS as $key => $route) {
            $urls[$key] = LocalizedUrl::route($route, [], $locale);
        }

        $urls['register'] = route('register');
        $urls['login'] = route('login');

        $nav = [];

        foreach (self::NAV as $key) {
            $nav[] = ['key' => $key, 'url' => $urls[$key]];
        }

        $moduleNav = [];

        foreach (Modules::NAV as $feature) {
            $route = Modules::routeName($feature);

            if ($route !== null && Modules::available($feature)) {
                $moduleNav[] = ['key' => $feature, 'url' => LocalizedUrl::route($route, [], $locale)];
            }
        }

        $contact = CompanyProfile::contact($code);
        $companyWebsite = SafeUrl::from(is_string($website = CompanyProfile::value('company_website')) ? $website : null);

        return [
            'demo' => PublicSiteMode::showcaseEnabled(),
            'indexable' => PublicSiteMode::indexable(),
            'urls' => $urls,
            'nav' => $nav,
            'module_nav' => $moduleNav,
            'contact' => [
                'email' => $contact['email'],
                'phone' => $contact['phone'],
                'address' => $contact['address'],
                'map_url' => $contact['map_url'],
            ],
            'social' => CompanyProfile::social(),
            'company' => [
                'name' => CompanyProfile::text('company_name', $code) ?? '',
                'legal_form' => CompanyProfile::text('company_legal_form', $code),
                'registration_number' => CompanyProfile::text('company_registration_number', $code),
                'website' => $companyWebsite !== null && str_starts_with(strtolower($companyWebsite), 'http') ? $companyWebsite : null,
                'university' => CompanyProfile::university($code),
            ],
            'footer' => [
                'about' => $this->settingText('footer_about', $code),
                'partnership' => $this->settingText('footer_partnership', $code),
            ],
            'app' => $this->app(),
            'features' => $this->features(),
            'modules' => Modules::all(),
            'analytics' => [
                'enabled' => (bool) PublicSiteSettings::valueOrDefault('analytics_enabled'),
                'consent_cookie' => AnalyticsConsent::cookieName(),
                'consent_version' => AnalyticsConsent::version(),
                'consent_days' => (int) config('asr.tracking.consent_cookie_days', 180),
            ],
        ];
    }

    /**
     * @return array{status: string, download_url: string|null, version: string|null, size_bytes: int|null, updated_at: string|null, play_store_url: string|null}
     */
    protected function app(): array
    {
        $release = AppRelease::current();
        $public = $release?->toPublicArray();
        $playStore = PublicSiteSettings::valueOrDefault('play_store_url');
        $playStore = is_string($playStore) ? SafeUrl::from($playStore) : null;

        return [
            'status' => $public === null ? 'prerelease' : 'available',
            'download_url' => $public['download_url'] ?? null,
            'version' => $public['version'] ?? null,
            'size_bytes' => $public['size_bytes'] ?? null,
            'updated_at' => $public['released_at'] ?? null,
            'play_store_url' => $playStore !== null && str_starts_with(strtolower($playStore), 'http') ? $playStore : null,
        ];
    }

    /**
     * @return array<string, bool>
     */
    protected function features(): array
    {
        $settings = FeatureSettings::resolveSafely();
        $features = [];

        foreach (FeatureSettings::FEATURES as $feature) {
            $features[$feature] = $settings !== null
                ? $settings->enabled($feature)
                : (bool) (FeatureSettings::defaults()[$feature] ?? false);
        }

        return $features;
    }

    /**
     * The current page in each locale (empty off localized public pages).
     *
     * @return array<string, string>
     */
    protected function alternates(Request $request): array
    {
        $route = $request->route();

        if (! $route instanceof Route || ! LocalizedRoutes::isPublicRoute($route)) {
            return [];
        }

        $alternates = [];

        foreach (Locale::cases() as $locale) {
            $url = LocalizedUrl::forRoute($route, $locale);

            if ($url !== null) {
                $alternates[$locale->value] = $url;
            }
        }

        return $alternates;
    }

    protected function suggestedLocale(Request $request): ?string
    {
        $suggested = $request->attributes->get('asr.suggested_locale');

        return is_string($suggested) && Locale::tryFrom($suggested) !== null ? $suggested : null;
    }

    protected function settingText(string $property, string $locale): ?string
    {
        $value = LocalizedValue::resolve(PublicSiteSettings::valueOrDefault($property), $locale);

        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
