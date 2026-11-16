<?php

namespace App\Filament\Admin\Widgets\Support;

use App\Support\Brand\BrandColors;

/**
 * Chart colours from the brand palette in effect (App\Support\Brand\BrandColors: the contract tokens, or
 * the scales derived from the colours chosen in BrandingSettings). The 500 shades keep a 3:1 contrast
 * for graphical objects against both the light and the dark panel backgrounds.
 */
final class ChartPalette
{
    public static function students(): string
    {
        return self::shade('primary', 500);
    }

    public static function teachers(): string
    {
        return self::shade('secondary', 500);
    }

    public static function staff(): string
    {
        return self::shade('accent', 500);
    }

    public static function alumni(): string
    {
        return self::shade('gray', 500);
    }

    public static function total(): string
    {
        return self::shade('primary', 600);
    }

    /**
     * Chart.js options for right-to-left locales: legend and tooltips read right to left and the
     * category axis sits on the right. Horizontal bars also grow from the right; time axes keep
     * their chronological left-to-right order.
     *
     * @return array<string, mixed>
     */
    public static function directionOptions(bool $isRtl, bool $isHorizontalBar = false): array
    {
        if (! $isRtl) {
            return [];
        }

        return [
            'plugins' => [
                'legend' => ['rtl' => true, 'textDirection' => 'rtl'],
                'tooltip' => ['rtl' => true, 'textDirection' => 'rtl'],
            ],
            'scales' => $isHorizontalBar
                ? ['x' => ['reverse' => true], 'y' => ['position' => 'right']]
                : ['y' => ['position' => 'right']],
        ];
    }

    /**
     * One shade (uppercase #RRGGBB) of a brand scale.
     */
    private static function shade(string $color, int $step): string
    {
        return BrandColors::palettes()[$color][$step];
    }
}
