<?php

namespace App\Filament\Admin\Pages\Settings\Support;

use App\Support\Brand\Contrast;
use App\Support\Brand\Palette;
use App\Support\Brand\PaletteGenerator;
use InvalidArgumentException;

/**
 * Colour helpers of the branding settings page: strict `#RRGGBB` normalisation (the format the page
 * validates and stores), the 50–950 scale the theme derives from a brand colour, and WCAG contrast grading.
 *
 * Scales and ratios come from the brand classes of App\Support\Brand (B1), the same ones the panels and the
 * public site use, so the preview shows what will be applied: the contract palette while a colour keeps its
 * contract value, otherwise PaletteGenerator's scale with the colour pinned at its anchor step (as
 * App\Support\Brand\BrandColors::palettes() does for the saved colours).
 */
final class BrandPalettePreview
{
    /** Minimum contrast of normal text (WCAG 2.x level AA). */
    public const float AA = 4.5;

    /** Minimum contrast of large text and UI components (WCAG 2.x level AA). */
    public const float AA_LARGE = 3.0;

    /** Minimum contrast of normal text (WCAG 2.x level AAA). */
    public const float AAA = 7.0;

    /**
     * The colour as uppercase `#RRGGBB`, or null when it is not a `#` followed by six hex digits.
     */
    public static function normalizeHex(?string $color): ?string
    {
        if ($color === null || preg_match('/^#([0-9a-f]{6})$/i', trim($color), $matches) !== 1) {
            return null;
        }

        return '#'.strtoupper($matches[1]);
    }

    /**
     * The step of a brand colour's scale that holds the colour itself (primary 600, secondary 700, accent 500).
     */
    public static function anchorStep(string $brandColor): int
    {
        return Palette::ANCHORS[$brandColor] ?? throw new InvalidArgumentException("Brand colour [{$brandColor}] has no anchor step.");
    }

    /**
     * The eleven shades (step => `#RRGGBB`) the theme uses for a brand colour set to $color.
     *
     * @return array<int, string>
     */
    public static function scale(string $brandColor, string $color): array
    {
        $hex = self::normalizeHex($color) ?? throw new InvalidArgumentException("[{$color}] is not a #RRGGBB colour.");

        if ($hex === Palette::anchor($brandColor)) {
            return Palette::scale($brandColor);
        }

        return PaletteGenerator::generate($hex, self::anchorStep($brandColor));
    }

    /**
     * WCAG 2.x contrast ratio between two colours, from 1 (none) to 21 (black on white).
     */
    public static function contrastRatio(string $foreground, string $background): float
    {
        return Contrast::ratio($foreground, $background);
    }

    /**
     * The WCAG level a contrast ratio reaches for text: `aaa`, `aa`, `aa_large` (large text only) or `fail`.
     */
    public static function contrastLevel(float $ratio): string
    {
        return match (true) {
            $ratio >= self::AAA => 'aaa',
            $ratio >= self::AA => 'aa',
            $ratio >= self::AA_LARGE => 'aa_large',
            default => 'fail',
        };
    }

    /**
     * A ratio shown with two decimals, never rounded up past a WCAG threshold (4.499 shows as 4.49).
     */
    public static function formatRatio(float $ratio): string
    {
        // The epsilon absorbs binary representation errors (4.29 * 100 = 428.999…) without rounding up.
        return number_format(floor($ratio * 100 + 1e-9) / 100, 2, '.', '');
    }
}
