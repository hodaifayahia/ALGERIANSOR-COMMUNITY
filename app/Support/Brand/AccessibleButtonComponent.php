<?php

namespace App\Support\Brand;

use Filament\Support\Facades\FilamentColor;
use Filament\Support\View\Components\ButtonComponent;

/**
 * Shade selection of solid Filament buttons, bound in place of Filament's ButtonComponent
 * (the extension point documented in Filament's "Customizing shade selection").
 *
 * Filament checks contrast with a gamma-2.2 approximation and, for darker shades, falls back to white
 * text without checking it, so with the brand palettes some solid buttons fell below WCAG AA (for example
 * white on secondary-600, accent-600 or sky-600 in dark mode, white on red-500 on hover). Here every pair
 * is measured with the exact WCAG formula, and brand colours keep their own shade:
 * primary-600 and secondary-700 with white text, accent-500 with dark text. The same pair is used in light
 * and dark mode; hover moves away from the text colour, so it never lowers the contrast.
 * Outlined buttons keep Filament's selection, which already meets AA with these palettes.
 */
final class AccessibleButtonComponent extends ButtonComponent
{
    /**
     * Background candidates in order of preference, after the brand anchor: [background, hover].
     *
     * @var list<array{int, int}>
     */
    private const array CANDIDATES = [
        [600, 700],
        [700, 800],
        [500, 400],
        [400, 300],
    ];

    /**
     * Dark text shades tried, darkest first, when white text is not readable on a background.
     *
     * @var list<int>
     */
    private const array DARK_TEXT_SHADES = [950, 900, 800];

    /**
     * @param  array<int, string>  $color
     * @return array<string, int>
     */
    public function getColorMap(array $color): array
    {
        if ($this->isOutlined) {
            return parent::getColorMap($color);
        }

        foreach ($this->backgroundCandidates($color) as [$background, $hover]) {
            $text = $this->readableTextShade($color, $background, $hover);

            if ($text === null) {
                continue;
            }

            return [
                'bg' => $background,
                'hover:bg' => $hover,
                'dark:bg' => $background,
                'dark:hover:bg' => $hover,
                'text' => $text,
                'hover:text' => $text,
                'dark:text' => $text,
                'dark:hover:text' => $text,
            ];
        }

        return parent::getColorMap($color);
    }

    /**
     * The brand anchor pair first (when the palette is a registered brand colour), then the generic candidates.
     *
     * @param  array<int, string>  $color
     * @return list<array{int, int}>
     */
    private function backgroundCandidates(array $color): array
    {
        $name = array_search($color, FilamentColor::getColors(), true);
        $anchor = is_string($name) ? BrandColors::anchorStepFor($name) : null;

        if ($anchor === null) {
            return self::CANDIDATES;
        }

        // Light text gets a darker hover, dark text (on the light accent anchor) a lighter one.
        $anchorPair = $anchor <= 500 ? [$anchor, $anchor - 100] : [$anchor, $anchor + 100];

        return [$anchorPair, ...self::CANDIDATES];
    }

    /**
     * White (0, as Filament encodes it) when it reaches AA on both shades, else the darkest palette shade
     * that does, else null.
     *
     * @param  array<int, string>  $color
     */
    private function readableTextShade(array $color, int $background, int $hover): ?int
    {
        if (! isset($color[$background], $color[$hover])) {
            return null;
        }

        if (Contrast::meetsAaText($color[$background], '#FFFFFF') && Contrast::meetsAaText($color[$hover], '#FFFFFF')) {
            return 0;
        }

        foreach (self::DARK_TEXT_SHADES as $shade) {
            if (! isset($color[$shade])) {
                continue;
            }

            if (Contrast::meetsAaText($color[$background], $color[$shade]) && Contrast::meetsAaText($color[$hover], $color[$shade])) {
                return $shade;
            }
        }

        return null;
    }
}
