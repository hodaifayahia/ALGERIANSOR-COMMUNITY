<?php

namespace App\Support\Help;

use App\Enums\HelpGuide;
use App\Enums\Locale;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\LocalizedUrl;
use App\Support\PublicSite\PublicSiteMode;
use App\Support\PublicSite\Seo\OgImageRenderer;
use App\Support\PublicSite\Seo\PageSeoBuilder;
use App\Support\PublicSite\Seo\SeoData;

/**
 * Metadata of the public help pages (Phase 11 contract §8): canonical URL of the current locale, hreflang alternates
 * (x-default = Arabic), indexable unless the whole site is not, default Open Graph image. Same as the news pages.
 */
final class HelpSeo
{
    public function __construct(
        private readonly PageSeoBuilder $seo,
        private readonly OgImageRenderer $og,
    ) {}

    public function index(Locale $locale): SeoData
    {
        return $this->build(
            (string) __('help-ui.seo.index_title', [], $locale->value),
            (string) __('help-ui.seo.index_description', [], $locale->value),
            'help.index',
            [],
            $locale,
        );
    }

    /**
     * @param  array{title: string, summary: string}  $card
     */
    public function guide(HelpGuide $guide, array $card, Locale $locale): SeoData
    {
        return $this->build($card['title'], $card['summary'], 'help.show', ['guide' => $guide->slug()], $locale);
    }

    /**
     * @param  array<string, string>  $params
     */
    private function build(string $title, string $description, string $routeName, array $params, Locale $locale): SeoData
    {
        return CurrentInstitution::instance()->runUnrestricted(function () use ($title, $description, $routeName, $params, $locale): SeoData {
            $siteName = $this->seo->siteName($locale);

            return new SeoData(
                title: $title,
                description: $description,
                canonical: LocalizedUrl::route($routeName, $params, $locale),
                robots: PublicSiteMode::indexable() ? SeoData::INDEX : SeoData::NOINDEX,
                alternates: LocalizedUrl::alternates($routeName, $params),
                locale: $locale,
                siteName: $siteName,
                image: [
                    'url' => $this->og->defaultImageUrl(),
                    'width' => OgImageRenderer::WIDTH,
                    'height' => OgImageRenderer::HEIGHT,
                    'alt' => (string) __('seo.og.alt', ['title' => $title, 'site' => $siteName], $locale->value),
                ],
            );
        });
    }
}
