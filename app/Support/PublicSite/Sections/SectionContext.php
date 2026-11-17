<?php

namespace App\Support\PublicSite\Sections;

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Support\PublicSite\Featured\FeaturedContent;
use App\Support\PublicSite\LocalizedUrl;
use App\Support\PublicSite\LocalizedValue;
use App\Support\PublicSite\Placeholder;
use App\Support\PublicSite\PublicSiteMode;
use App\Support\PublicSite\SafeMarkdown;
use App\Support\PublicSite\SafeUrl;
use App\Support\PublicSite\Showcase\ShowcaseRepository;
use App\Support\PublicSite\SiteImages;
use App\Support\PublicSite\Stats\PublicStats;
use App\Support\PublicSite\Stats\StatsSnapshot;

/**
 * What a presenter knows about the page being built (contract §2.4): page, locale, hero variant and preview flag,
 * plus the helpers every presenter must use for CMS values (placeholder rule, safe URLs, safe Markdown, images).
 */
final readonly class SectionContext
{
    public function __construct(
        public PublicPageKey $page,
        public Locale $locale,
        public string $heroVariant = 'a',
        public bool $preview = false,
    ) {}

    /**
     * A translatable value (or plain string) in the page's locale, with the placeholder rule; in the admin preview a
     * stripped placeholder returns the translated "to fill" badge text instead of null.
     */
    public function text(mixed $translations): ?string
    {
        $resolved = LocalizedValue::resolveWithLang($translations, $this->locale->value);

        if ($resolved !== null) {
            return $resolved['text'];
        }

        return $this->preview && Placeholder::contains($translations) ? __('website.preview.to_fill') : null;
    }

    /**
     * Long-form text with the language it came from: `lang` is set only when the text fell back to another locale
     * than the page's (emit it as `<key>` + `<key>_lang`, WCAG 3.1.2).
     *
     * @return array{text: string, lang: string|null}|null
     */
    public function localized(mixed $translations): ?array
    {
        $resolved = LocalizedValue::resolveWithLang($translations, $this->locale->value);

        if ($resolved === null) {
            $badge = $this->text($translations);

            return $badge === null ? null : ['text' => $badge, 'lang' => null];
        }

        return [
            'text' => $resolved['text'],
            'lang' => $resolved['lang'] === $this->locale->value ? null : $resolved['lang'],
        ];
    }

    /**
     * A list of items (repeater content) with every translation leaf resolved; non-array entries are dropped.
     *
     * @return list<array<array-key, mixed>>
     */
    public function items(mixed $list): array
    {
        if (! is_array($list)) {
            return [];
        }

        $items = [];

        foreach ($list as $item) {
            $resolved = LocalizedValue::resolve($item, $this->locale->value);

            if (is_array($resolved)) {
                $items[] = $resolved;
            }
        }

        return $items;
    }

    /**
     * An admin-entered href, safe and localized: `javascript:`/`data:`/protocol-relative values become null, paths
     * of localized public pages get the page's locale prefix.
     */
    public function href(?string $href): ?string
    {
        if (! PublicSiteMode::showsPlaceholders() && Placeholder::contains($href)) {
            return null;
        }

        $safe = SafeUrl::from($href);

        return $safe === null ? null : LocalizedUrl::localizeHref($safe, $this->locale);
    }

    /**
     * Translatable Markdown resolved in the page's locale and rendered safely (raw HTML stripped, unsafe links removed).
     */
    public function markdown(mixed $translations): ?string
    {
        return SafeMarkdown::render($this->text($translations));
    }

    /**
     * A site image as an ImageSource array (uploaded conversions, else the catalogue default).
     *
     * @return array{src: string|null, webp_srcset: string|null, avif_srcset: string|null, width: int|null, height: int|null, alt: string}
     */
    public function image(string $siteImageKey, ?string $alt = null): array
    {
        return SiteImages::get($siteImageKey, $alt)->toArray();
    }

    public function showcase(): ShowcaseRepository
    {
        return app(ShowcaseRepository::class);
    }

    public function featured(): FeaturedContent
    {
        return app(FeaturedContent::class);
    }

    public function stats(): StatsSnapshot
    {
        return app(PublicStats::class)->snapshot();
    }
}
