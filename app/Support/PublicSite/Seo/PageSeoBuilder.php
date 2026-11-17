<?php

namespace App\Support\PublicSite\Seo;

use App\Enums\LegalPageKey;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Settings\GeneralSettings;
use App\Settings\PublicSiteSettings;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\LocalizedUrl;
use App\Support\PublicSite\Placeholder;
use App\Support\PublicSite\PublicSiteMode;
use Illuminate\Support\Collection;

/**
 * Head metadata of the public pages (contract §5.1, §5.3, §5.4).
 *
 * Title and description come from the page row in the **current locale only**; an empty or placeholder value falls
 * back to the first visible section's SEO summary of that locale, then the default meta description of that locale
 * (PublicSiteSettings), then the translated page name — never to another locale's meta, which would duplicate content
 * across the hreflang set. The canonical URL is the current locale's URL; `x-default` is the Arabic one.
 *
 * The Open Graph image is the page's uploaded `og_image` (`og` conversion), else the already generated image (direct
 * file URL), else the generating route when rendering is possible, else the default image. Every method computes
 * unrestricted (rule R1): page builds are cached and shown to every visitor.
 */
class PageSeoBuilder implements SeoBuilder
{
    public function __construct(
        protected JsonLd $jsonLd,
        protected OgImageRenderer $og,
    ) {}

    public function forPage(PublicPage $page, array $sections, Locale $locale): SeoData
    {
        return CurrentInstitution::instance()->runUnrestricted(function () use ($page, $locale): SeoData {
            $key = $page->key;
            $title = $this->pageTitle($page, $locale);
            $description = $this->pageDescription($page, $locale);
            $siteName = $this->siteName($locale);

            return new SeoData(
                title: $title,
                description: $description,
                canonical: LocalizedUrl::page($key, $locale),
                robots: PublicSiteMode::indexable() && $page->is_indexable ? SeoData::INDEX : SeoData::NOINDEX,
                alternates: LocalizedUrl::alternates($key->routeName()),
                locale: $locale,
                siteName: $siteName,
                image: $this->image($key->value, $locale, $title, $siteName, $page),
                jsonLd: $this->jsonLd->forPage($page, $locale, $title, $description),
            );
        });
    }

    public function forLegal(LegalPageKey $key, Locale $locale): SeoData
    {
        return CurrentInstitution::instance()->runUnrestricted(function () use ($key, $locale): SeoData {
            $title = $this->legalTitle($key, $locale);
            $description = (string) __('seo.legal.'.$key->value.'.description', [], $locale->value);
            $siteName = $this->siteName($locale);

            return new SeoData(
                title: $title,
                description: $description,
                canonical: LocalizedUrl::legal($key, $locale),
                robots: PublicSiteMode::indexable() ? SeoData::INDEX : SeoData::NOINDEX,
                alternates: LocalizedUrl::alternates($key->routeName()),
                locale: $locale,
                siteName: $siteName,
                image: $this->image($key->value, $locale, $title, $siteName),
                jsonLd: $this->jsonLd->forLegal($key, $locale, $title, $description),
            );
        });
    }

    public function forUtility(string $title, string $routeName, Locale $locale): SeoData
    {
        return CurrentInstitution::instance()->runUnrestricted(fn (): SeoData => new SeoData(
            title: $title,
            description: null,
            canonical: LocalizedUrl::route($routeName, [], $locale),
            robots: SeoData::NOINDEX,
            alternates: LocalizedUrl::alternates($routeName),
            locale: $locale,
            siteName: $this->siteName($locale),
            image: $this->imageArray($this->og->defaultImageUrl(), $title, $this->siteName($locale), $locale),
        ));
    }

    /**
     * The page title in the locale: the page's meta title, else the translated page name.
     */
    public function pageTitle(PublicPage $page, Locale $locale): string
    {
        return $this->currentLocaleOnly($page->getTranslation('meta_title', $locale->value, false))
            ?? (string) __('seo.pages.'.$page->key->value, [], $locale->value);
    }

    /**
     * The title of a page key whether or not its row exists (OG images).
     */
    public function titleFor(PublicPageKey $key, Locale $locale): string
    {
        $page = PublicPage::query()->where('key', $key->value)->first();

        return $page === null ? (string) __('seo.pages.'.$key->value, [], $locale->value) : $this->pageTitle($page, $locale);
    }

    public function legalTitle(LegalPageKey $key, Locale $locale): string
    {
        return (string) __('seo.legal.'.$key->value.'.title', [], $locale->value);
    }

    public function pageDescription(PublicPage $page, Locale $locale): string
    {
        $own = $this->currentLocaleOnly($page->getTranslation('meta_description', $locale->value, false));

        if ($own !== null) {
            return $own;
        }

        foreach ($this->visibleSections($page) as $section) {
            $summary = $this->currentLocaleOnly($section->getTranslation('seo_summary', $locale->value, false));

            if ($summary !== null) {
                return $summary;
            }
        }

        $default = PublicSiteSettings::valueOrDefault('default_meta_description');
        $default = is_array($default) ? $this->currentLocaleOnly($default[$locale->value] ?? null) : null;

        return $default ?? (string) __('seo.pages.'.$page->key->value, [], $locale->value);
    }

    public function siteName(Locale $locale): string
    {
        $name = GeneralSettings::translatedOrDefault('site_short_name', $locale->value);

        return trim($name) !== '' && ! Placeholder::contains($name) ? $name : (string) config('app.name', 'ASR');
    }

    /**
     * The Open Graph image of a page (fallback chain of contract §5.1 and §5.4).
     *
     * @return array{url: string, width: int, height: int, alt: string}
     */
    public function image(string $pageKey, Locale $locale, string $title, string $siteName, ?PublicPage $page = null): array
    {
        $uploaded = $page?->exists ? $page->getFirstMedia(PublicPage::OG_IMAGE_COLLECTION) : null;

        if ($uploaded !== null && $uploaded->hasGeneratedConversion('og')) {
            return $this->imageArray($uploaded->getUrl('og'), $title, $siteName, $locale);
        }

        $url = $this->og->cachedUrl($pageKey, $locale, $title, $siteName);

        if ($url === null && $this->og->canRender()) {
            $url = route('og.image', ['locale' => $locale->value, 'page' => $pageKey]);
        }

        return $this->imageArray($url ?? $this->og->defaultImageUrl(), $title, $siteName, $locale);
    }

    /**
     * @return array{url: string, width: int, height: int, alt: string}
     */
    protected function imageArray(string $url, string $title, string $siteName, Locale $locale): array
    {
        return [
            'url' => $url,
            'width' => OgImageRenderer::WIDTH,
            'height' => OgImageRenderer::HEIGHT,
            'alt' => (string) __('seo.og.alt', ['title' => $title, 'site' => $siteName], $locale->value),
        ];
    }

    /**
     * @return Collection<int, PageSection>
     */
    protected function visibleSections(PublicPage $page): Collection
    {
        if (! $page->exists) {
            return new Collection;
        }

        return $page->relationLoaded('sections')
            ? $page->sections->where('is_visible', true)->values()
            : $page->visibleSections()->get();
    }

    /**
     * The value when it is filled and holds no placeholder (never another locale's meta: duplicate content).
     */
    protected function currentLocaleOnly(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '' || Placeholder::contains($value)) {
            return null;
        }

        return trim($value);
    }
}
