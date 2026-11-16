<?php

namespace App\Support\Brand;

use InvalidArgumentException;

/**
 * WCAG 2.x contrast ratios with the exact sRGB formula, measured on the 8-bit colour a browser renders.
 *
 * Filament's own color maps use a gamma-2.2 approximation, which overrates some pairs (for example
 * white on a 600 shade); brand components use this class to decide.
 */
final class Contrast
{
    /**
     * WCAG 2.x level AA minimum for normal-size text (success criterion 1.4.3).
     */
    public const float AA_TEXT = 4.5;

    /**
     * @param  string  $first  Hex (`#RGB`, `#RRGGBB`) or `oklch(L C H)` colour
     * @param  string  $second  Hex (`#RGB`, `#RRGGBB`) or `oklch(L C H)` colour
     */
    public static function ratio(string $first, string $second): float
    {
        $firstLuminance = self::relativeLuminance($first);
        $secondLuminance = self::relativeLuminance($second);

        return (max($firstLuminance, $secondLuminance) + 0.05) / (min($firstLuminance, $secondLuminance) + 0.05);
    }

    public static function meetsAaText(string $first, string $second): bool
    {
        return self::ratio($first, $second) >= self::AA_TEXT;
    }

    /**
     * WCAG relative luminance (0 for black, 1 for white).
     */
    public static function relativeLuminance(string $color): float
    {
        $hex = self::toHex($color);

        $channels = array_map(static function (string $pair): float {
            $channel = hexdec($pair) / 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    private static function toHex(string $color): string
    {
        if (str_starts_with(strtolower(trim($color)), 'oklch(')) {
            return Oklch::fromCss($color)->toHex();
        }

        return Palette::normalizeHex($color) ?? throw new InvalidArgumentException("[{$color}] is not a hex or oklch() colour.");
    }
}
