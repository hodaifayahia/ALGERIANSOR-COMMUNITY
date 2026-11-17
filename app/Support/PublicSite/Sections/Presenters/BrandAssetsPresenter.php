<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\Brand\BrandAssets;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `brand_assets` (/media-kit): the programme's logos for the press (contract §3.2): the logo uploaded in the general
 * settings, else the bundled one (PNG and WebP), plus the dark-background variant when uploaded. The University of
 * Ghardaïa is shown for display only: its logo once uploaded on the institution record, else its name as text; it is
 * never offered for download (its use needs the university's permission).
 *
 * Payload `data`: array{usage_note: string|null, usage_note_lang?: string, brand_name: string,
 * logos: list<array{key: 'light'|'dark', preview: string, width: int|null, height: int|null, downloads: list<array{format: string, url: string}>}>,
 * university: array{name: string, short_name: string|null, url: string|null, logo: string|null}}
 */
class BrandAssetsPresenter implements SectionPresenter
{
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $data = [];
        StoryTimelinePresenter::put($data, 'usage_note', $context->localized($section->contentValue('usage_note')));

        $data['brand_name'] = BrandAssets::fullName();
        $data['logos'] = self::logos();
        $data['university'] = CompanyProfile::university($context->locale->value);

        return SectionPayload::static($data);
    }

    /**
     * @return list<array{key: 'light'|'dark', preview: string, width: int|null, height: int|null, downloads: list<array{format: string, url: string}>}>
     */
    public static function logos(): array
    {
        $custom = BrandAssets::customLogoUrl();

        $logos = [
            $custom !== null
                ? [
                    'key' => 'light',
                    'preview' => $custom,
                    'width' => null,
                    'height' => null,
                    'downloads' => [['format' => self::format($custom), 'url' => $custom]],
                ]
                : [
                    'key' => 'light',
                    'preview' => asset(BrandAssets::LOGO_WEBP),
                    'width' => BrandAssets::LOGO_WIDTH,
                    'height' => BrandAssets::LOGO_HEIGHT,
                    'downloads' => [
                        ['format' => 'png', 'url' => asset(BrandAssets::LOGO_PNG)],
                        ['format' => 'webp', 'url' => asset(BrandAssets::LOGO_WEBP)],
                    ],
                ],
        ];

        $dark = BrandAssets::customDarkLogoUrl();

        if ($dark !== null) {
            $logos[] = [
                'key' => 'dark',
                'preview' => $dark,
                'width' => null,
                'height' => null,
                'downloads' => [['format' => self::format($dark), 'url' => $dark]],
            ];
        }

        return $logos;
    }

    private static function format(string $url): string
    {
        $extension = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));

        return in_array($extension, ['png', 'webp', 'jpg', 'jpeg'], true) ? $extension : 'png';
    }
}
