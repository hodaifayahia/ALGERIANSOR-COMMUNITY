<?php

namespace App\Support\News;

use App\Enums\Locale;
use App\Models\NewsPost;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\LocalizedUrl;
use App\Support\PublicSite\PublicSiteMode;
use App\Support\PublicSite\Seo\JsonLd;
use App\Support\PublicSite\Seo\OgImageRenderer;
use App\Support\PublicSite\Seo\PageSeoBuilder;
use App\Support\PublicSite\Seo\SeoData;

/**
 * Metadata of the public news pages (Phase 8 contract §6): canonical URL of the current locale, hreflang alternates
 * (x-default = Arabic), indexable unless the site is not; an article is `og:type` article with its cover as Open Graph
 * image (else the default image) and JSON-LD NewsArticle published by the university.
 */
final class NewsSeo
{
    public function __construct(
        private readonly PageSeoBuilder $seo,
        private readonly JsonLd $jsonLd,
        private readonly OgImageRenderer $og,
        private readonly PublicNews $news,
    ) {}

    public function index(Locale $l): SeoData
    {
        return CurrentInstitution::instance()->runUnrestricted(function () use ($l): SeoData {
            $title = (string) __('news.public.title', [], $l->value);
            $siteName = $this->seo->siteName($l);

            return new SeoData(
                title: $title,
                description: (string) __('news.public.intro', [], $l->value),
                canonical: LocalizedUrl::route('news.index', [], $l),
                robots: PublicSiteMode::indexable() ? SeoData::INDEX : SeoData::NOINDEX,
                alternates: LocalizedUrl::alternates('news.index'),
                locale: $l,
                siteName: $siteName,
                image: $this->image($this->og->defaultImageUrl(), $title, $siteName, $l),
            );
        });
    }

    public function article(NewsPost $p, Locale $l): SeoData
    {
        return CurrentInstitution::instance()->runUnrestricted(function () use ($p, $l): SeoData {
            $card = $this->news->card($p, $l);
            $siteName = $this->seo->siteName($l);
            $canonical = $p->url($l);
            $cover = $p->coverUrl('card');

            return new SeoData(
                title: $card['title'],
                description: $card['excerpt'],
                canonical: $canonical,
                robots: PublicSiteMode::indexable() ? SeoData::INDEX : SeoData::NOINDEX,
                alternates: LocalizedUrl::alternates('news.show', ['slug' => $p->slug]),
                locale: $l,
                siteName: $siteName,
                image: $this->image($cover ?? $this->og->defaultImageUrl(), $card['title'], $siteName, $l),
                ogType: 'article',
                jsonLd: $this->jsonLd->graph([
                    $this->jsonLd->newsArticle([
                        'headline' => $card['title'],
                        'description' => $card['excerpt'],
                        'url' => $canonical,
                        'image' => $cover,
                        'published_at' => $p->published_at,
                        'updated_at' => $p->updated_at,
                        'locale' => $card['title_lang'] ?? $l->value,
                    ]),
                    $this->jsonLd->educationalOrganization($l),
                ]),
            );
        });
    }

    /**
     * @return array{url: string, width: int, height: int, alt: string}
     */
    private function image(string $url, string $title, string $siteName, Locale $locale): array
    {
        return [
            'url' => $url,
            'width' => OgImageRenderer::WIDTH,
            'height' => OgImageRenderer::HEIGHT,
            'alt' => (string) __('seo.og.alt', ['title' => $title, 'site' => $siteName], $locale->value),
        ];
    }
}
