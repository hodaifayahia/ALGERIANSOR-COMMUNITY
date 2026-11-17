<?php

namespace App\Providers;

use App\Enums\LegalPageKey;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Listeners\PublicSite\RecordPartnerApplicationConversion;
use App\Support\Partners\RegistryAgreementSource;
use App\Support\PublicSite\Agreements\AgreementSource;
use App\Support\PublicSite\ContentVersion;
use App\Support\PublicSite\Featured\FeaturedContent;
use App\Support\PublicSite\PublicPageBuilder;
use App\Support\PublicSite\Sections\SectionRegistry;
use App\Support\PublicSite\Seo\PageSeoBuilder;
use App\Support\PublicSite\Seo\SeoBuilder;
use App\Support\PublicSite\Showcase\ShowcaseRepository;
use App\Support\PublicSite\SiteChrome;
use App\Support\PublicSite\Stats\CachedPublicStats;
use App\Support\PublicSite\Stats\PublicStats;
use App\Support\PublicSite\Tracking\ConversionRecorder;
use App\Support\PublicSite\Tracking\DatabaseConversionRecorder;
use App\Support\PublicSite\Tracking\HeroVariantResolver;
use App\Support\PublicSite\Tracking\SettingsHeroVariantResolver;
use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Spatie\LaravelSettings\Events\SettingsSaved;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wiring of the public site (Phase 3 contract §2.4, §4.3, §7.2):
 *
 * - bindings of the extension points (owners replace the stub bodies, never this provider);
 * - rate limiters of the public endpoints (forms go back with a translated error, ADR-032);
 * - ContentVersion bumps whenever public content changes. Listeners use string event names, so no model is
 *   autoloaded at boot;
 * - the partner application conversion listener.
 */
class PublicSiteServiceProvider extends ServiceProvider
{
    /**
     * Models whose saves and deletes change public pages (Phase 3 content, the Phase 2 partner display and university
     * data, the lead faculty's name).
     *
     * @var list<string>
     */
    public const array VERSIONED_MODELS = [
        'App\\Models\\PublicPage',
        'App\\Models\\PageSection',
        'App\\Models\\SiteImage',
        'App\\Models\\FaqItem',
        'App\\Models\\Testimonial',
        'App\\Models\\TeamMember',
        'App\\Models\\MediaMention',
        'App\\Models\\AppRelease',
        'App\\Models\\Organization',
        'App\\Models\\Institution',
        'App\\Models\\Faculty',
        'App\\Models\\NewsPost',
        'App\\Models\\Agreement',
    ];

    /**
     * Settings groups shown on public pages.
     *
     * @var list<string>
     */
    public const array VERSIONED_SETTINGS = ['company_profile', 'public_site', 'general', 'branding', 'features'];

    public function register(): void
    {
        $this->app->bind(SeoBuilder::class, PageSeoBuilder::class);
        $this->app->scoped(PublicStats::class, CachedPublicStats::class);
        $this->app->bind(ConversionRecorder::class, DatabaseConversionRecorder::class);
        $this->app->bind(HeroVariantResolver::class, SettingsHeroVariantResolver::class);
        $this->app->scoped(AgreementSource::class, RegistryAgreementSource::class);
        // Registrations happen once at boot (later modules' providers), so the registry is a singleton.
        $this->app->singleton(FeaturedContent::class);
        $this->app->scoped(ShowcaseRepository::class);
        $this->app->singleton(SectionRegistry::class);
        $this->app->bind(PublicPageBuilder::class);
        $this->app->bind(SiteChrome::class);
    }

    public function boot(): void
    {
        $this->configureRateLimiting();
        $this->bumpContentVersionOnChanges();

        Event::listen('eloquent.created: App\\Models\\PartnerApplication', RecordPartnerApplicationConversion::class);
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('contact', fn (Request $request): array => [
            Limit::perMinute(3)->by('contact|'.$request->ip())->response($this->throttledForm('message')),
            Limit::perDay(20)->by('contact-day|'.$request->ip())->response($this->throttledForm('message')),
        ]);

        RateLimiter::for('newsletter', fn (Request $request): array => [
            Limit::perMinute(5)->by('newsletter|'.$request->ip())->response($this->throttledForm('email')),
            Limit::perHour(3)
                ->by('newsletter-email|'.Str::lower(trim((string) $request->input('email'))))
                ->response($this->throttledForm('email')),
        ]);

        // Excess tracking events are dropped silently: the client never retries.
        RateLimiter::for('tracking', fn (Request $request): Limit => Limit::perMinute(120)
            ->by('tracking|'.$request->ip())
            ->response(fn (): Response => response()->noContent()));

        RateLimiter::for('downloads', fn (Request $request): Limit => Limit::perMinute(20)
            ->by('downloads|'.$request->ip()));

        // Known page × locale keys bypass the limiter (crawlers share addresses and arrive in bursts); only unknown
        // keys, which could force renders, are limited.
        RateLimiter::for('og', fn (Request $request): Limit => self::isKnownOgKey($request)
            ? Limit::none()
            : Limit::perMinute(60)->by('og|'.$request->ip()));
    }

    /**
     * Whether an `og.image` request names an existing locale and page.
     */
    public static function isKnownOgKey(Request $request): bool
    {
        $locale = $request->route('locale');
        $page = $request->route('page');

        if (! is_string($locale) || ! is_string($page) || Locale::tryFrom($locale) === null) {
            return false;
        }

        return PublicPageKey::tryFrom($page) !== null || LegalPageKey::tryFrom($page) !== null;
    }

    /**
     * A throttled public form goes back with the translated error on the given field (ADR-032).
     *
     * @return Closure(Request, array<string, mixed>): Response
     */
    protected function throttledForm(string $field): Closure
    {
        return function (Request $request, array $headers) use ($field): Response {
            $message = (string) __('engagement.errors.rate_limited');

            if ($request->wantsJson()) {
                return new JsonResponse(['message' => $message, 'errors' => [$field => [$message]]], 429, $headers);
            }

            return back()->withInput($request->except(['hp_field']))->withErrors([$field => $message])->withHeaders($headers);
        };
    }

    protected function bumpContentVersionOnChanges(): void
    {
        $bump = static function (): void {
            ContentVersion::bump();
        };

        foreach (self::VERSIONED_MODELS as $model) {
            Event::listen("eloquent.saved: {$model}", $bump);
            Event::listen("eloquent.deleted: {$model}", $bump);
        }

        $mediaModel = config('media-library.media_model');

        if (is_string($mediaModel) && $mediaModel !== '') {
            $onMedia = static function (mixed $media): void {
                $owner = is_object($media) ? ($media->model_type ?? null) : null;

                if (is_string($owner) && self::isVersionedModel($owner)) {
                    ContentVersion::bump();
                }
            };

            Event::listen("eloquent.saved: {$mediaModel}", $onMedia);
            Event::listen("eloquent.deleted: {$mediaModel}", $onMedia);
        }

        Event::listen(SettingsSaved::class, static function (SettingsSaved $event): void {
            if (in_array($event->settings::group(), self::VERSIONED_SETTINGS, true)) {
                ContentVersion::bump();
            }
        });
    }

    /**
     * Whether a media owner is a versioned model (by class name or morph alias).
     */
    public static function isVersionedModel(string $type): bool
    {
        if (in_array($type, self::VERSIONED_MODELS, true)) {
            return true;
        }

        $class = Relation::getMorphedModel($type);

        return $class !== null && in_array($class, self::VERSIONED_MODELS, true);
    }
}
