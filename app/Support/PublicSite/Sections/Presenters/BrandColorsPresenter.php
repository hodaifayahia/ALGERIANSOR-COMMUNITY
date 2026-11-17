<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Settings\BrandingSettings;
use App\Settings\CompanyProfileSettings;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `brand_colors` (/media-kit): the official colours (company profile `brand_colors`: token, hex, translated name).
 * The brand anchors of BrandingSettings (primary, secondary, accent) override the hex of the matching `<anchor>-*`
 * token, so the media kit always shows the colours the site actually uses; when the list is empty, the three anchors
 * are shown (named by the component). Invalid hex values are left out.
 *
 * Payload `data`: array{colors: list<array{token: string, hex: string, name: string|null, rgb: string}>}
 */
class BrandColorsPresenter implements SectionPresenter
{
    /**
     * Token prefix => BrandingSettings property.
     *
     * @var array<string, string>
     */
    public const array ANCHORS = [
        'primary' => 'primary_color',
        'secondary' => 'secondary_color',
        'accent' => 'accent_color',
    ];

    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $anchors = [];

        foreach (self::ANCHORS as $prefix => $property) {
            $hex = self::hex(BrandingSettings::valueOrDefault($property));

            if ($hex !== null) {
                $anchors[$prefix] = $hex;
            }
        }

        $colors = [];
        $stored = CompanyProfileSettings::valueOrDefault('brand_colors');

        foreach (is_array($stored) ? $stored : [] as $item) {
            if (! is_array($item) || ! is_string($item['token'] ?? null) || trim($item['token']) === '') {
                continue;
            }

            $token = trim($item['token']);
            $prefix = explode('-', $token)[0];
            $hex = $anchors[$prefix] ?? self::hex($item['hex'] ?? null);

            if ($hex === null) {
                continue;
            }

            $colors[] = ['token' => $token, 'hex' => $hex, 'name' => $context->text($item['name'] ?? null), 'rgb' => self::rgb($hex)];
            unset($anchors[$prefix]);
        }

        if ($colors === []) {
            foreach ($anchors as $prefix => $hex) {
                $colors[] = ['token' => $prefix, 'hex' => $hex, 'name' => null, 'rgb' => self::rgb($hex)];
            }
        }

        return $colors === [] ? null : SectionPayload::static(['colors' => $colors]);
    }

    public static function hex(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^#([0-9a-f]{6})$/i', trim($value)) !== 1) {
            return null;
        }

        return strtoupper(trim($value));
    }

    private static function rgb(string $hex): string
    {
        [$red, $green, $blue] = sscanf($hex, '#%02x%02x%02x') ?? [0, 0, 0];

        return "{$red}, {$green}, {$blue}";
    }
}
