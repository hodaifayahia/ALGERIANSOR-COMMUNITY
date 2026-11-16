<?php

namespace App\Support\Brand;

use App\Settings\BrandingSettings;
use Filament\Support\Colors\Color;

/**
 * The brand colours in effect: the contract palette (Palette::DEFAULTS), with the primary, secondary
 * and accent scales regenerated from BrandingSettings when an administrator chose other colours.
 *
 * Settings are read when a method is called (never while a panel is being configured) and safely:
 * a missing settings table or an invalid value falls back to the contract palette.
 */
final class BrandColors
{
    /**
     * The scales an administrator can change in BrandingSettings.
     *
     * @var list<string>
     */
    public const array CONFIGURABLE = ['primary', 'secondary', 'accent'];

    /**
     * Filament colour names that are fed by another brand scale.
     *
     * @var array<string, string>
     */
    public const array FILAMENT_ALIASES = [
        'success' => 'secondary',
        'warning' => 'accent',
    ];

    /**
     * Derived scales, keyed by "<anchor step>:<hex>". Generating a scale is deterministic and cheaper
     * than a cache-store round trip, so derived scales are kept in memory for the whole process.
     *
     * @var array<string, array<int, string>>
     */
    private static array $generatedScales = [];

    /**
     * Every brand scale as uppercase hex keyed by step, with the configured colours applied.
     *
     * @return array<string, array<int, string>>
     */
    public static function palettes(): array
    {
        $palettes = Palette::DEFAULTS;

        foreach (self::configuredColors() as $name => $hex) {
            $anchor = Palette::ANCHORS[$name];

            $palettes[$name] = self::$generatedScales["{$anchor}:{$hex}"] ??= PaletteGenerator::generate($hex, $anchor);
        }

        return $palettes;
    }

    /**
     * The panel colours, in the format Filament registers: `oklch()` strings keyed by step 50–950.
     * primary → primary, gray → gray, success → secondary, warning → accent, danger → red, info → sky,
     * plus `secondary` and `accent` under their own names.
     *
     * @return array<string, array<int, string>>
     */
    public static function forFilament(): array
    {
        $palettes = self::palettes();

        return [
            'primary' => self::toOklch($palettes['primary']),
            'gray' => self::toOklch($palettes['gray']),
            'success' => self::toOklch($palettes['secondary']),
            'warning' => self::toOklch($palettes['accent']),
            'danger' => Color::Red,
            'info' => Color::Sky,
            'secondary' => self::toOklch($palettes['secondary']),
            'accent' => self::toOklch($palettes['accent']),
        ];
    }

    /**
     * A `:root` rule redefining the Tailwind tokens of the scales that BrandingSettings changed, for the
     * public site (the panels receive the same colours through forFilament()). Empty when nothing changed.
     */
    public static function cssVariables(): string
    {
        $palettes = self::palettes();
        $declarations = [];

        foreach (self::CONFIGURABLE as $name) {
            if ($palettes[$name] === Palette::DEFAULTS[$name]) {
                continue;
            }

            foreach ($palettes[$name] as $step => $hex) {
                $declarations[] = "--color-{$name}-{$step}: {$hex};";
            }
        }

        return $declarations === [] ? '' : ':root { '.implode(' ', $declarations).' }';
    }

    /**
     * The step whose shade is the brand colour itself, for a Filament colour name; null for colours that
     * are not configurable brand scales (gray, danger, info…).
     */
    public static function anchorStepFor(string $filamentColor): ?int
    {
        $name = self::FILAMENT_ALIASES[$filamentColor] ?? $filamentColor;

        return in_array($name, self::CONFIGURABLE, true) ? Palette::ANCHORS[$name] : null;
    }

    /**
     * The configured colours that are valid hex values and differ from the contract anchors.
     *
     * @return array<string, string>
     */
    private static function configuredColors(): array
    {
        $settings = BrandingSettings::resolveSafely();

        if ($settings === null) {
            return [];
        }

        $configured = [
            'primary' => $settings->primary_color,
            'secondary' => $settings->secondary_color,
            'accent' => $settings->accent_color,
        ];

        $colors = [];

        foreach ($configured as $name => $value) {
            $hex = Palette::normalizeHex($value);

            if ($hex !== null && $hex !== Palette::anchor($name)) {
                $colors[$name] = $hex;
            }
        }

        return $colors;
    }

    /**
     * @param  array<int, string>  $scale
     * @return array<int, string>
     */
    private static function toOklch(array $scale): array
    {
        return array_map(static fn (string $hex): string => Oklch::fromHex($hex)->toCss(), $scale);
    }
}
