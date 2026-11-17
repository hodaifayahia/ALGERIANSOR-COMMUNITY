<?php

namespace App\Support\PublicSite\Seo;

use App\Enums\Locale;

/**
 * Head metadata of a public page (contract §5.1), rendered by resources/js/components/seo/SeoHead.vue.
 */
final readonly class SeoData
{
    public const string INDEX = 'index,follow';

    public const string NOINDEX = 'noindex,nofollow';

    /**
     * @param  array<string, string>  $alternates  hreflang (ar, fr, en, x-default) => absolute URL
     * @param  array{url: string, width: int, height: int, alt: string}  $image
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public string $canonical,
        public string $robots,
        public array $alternates,
        public Locale $locale,
        public string $siteName,
        public array $image,
        public string $ogType = 'website',
        public ?string $jsonLd = null,
    ) {}

    /**
     * Open Graph locale of a site locale (Algerian French and Arabic, US English).
     */
    public static function ogLocale(Locale $locale): string
    {
        return match ($locale) {
            Locale::Ar => 'ar_DZ',
            Locale::Fr => 'fr_DZ',
            Locale::En => 'en_US',
        };
    }

    /**
     * @return array{title: string, description: string|null, canonical: string, robots: string, alternates: list<array{hreflang: string, href: string}>, og: array{type: string, title: string, description: string|null, url: string, site_name: string, locale: string, locale_alternates: list<string>, image: array{url: string, width: int, height: int, alt: string}}, twitter: array{card: string}, json_ld: string|null}
     */
    public function toArray(): array
    {
        $alternates = [];

        foreach ($this->alternates as $hreflang => $href) {
            $alternates[] = ['hreflang' => (string) $hreflang, 'href' => $href];
        }

        $localeAlternates = [];

        foreach (Locale::cases() as $locale) {
            if ($locale !== $this->locale) {
                $localeAlternates[] = self::ogLocale($locale);
            }
        }

        return [
            'title' => $this->title,
            'description' => $this->description,
            'canonical' => $this->canonical,
            'robots' => $this->robots,
            'alternates' => $alternates,
            'og' => [
                'type' => $this->ogType,
                'title' => $this->title,
                'description' => $this->description,
                'url' => $this->canonical,
                'site_name' => $this->siteName,
                'locale' => self::ogLocale($this->locale),
                'locale_alternates' => $localeAlternates,
                'image' => $this->image,
            ],
            'twitter' => ['card' => 'summary_large_image'],
            'json_ld' => $this->jsonLd,
        ];
    }
}
