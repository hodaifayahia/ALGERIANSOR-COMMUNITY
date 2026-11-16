<?php

namespace App\Support\Brand;

use InvalidArgumentException;

/**
 * The ASR brand palette: PHP mirror of the Tailwind tokens in resources/css/brand/tokens.css
 * (docs/architecture/phase-1-contract.md §6). The two must stay identical; a test enforces it.
 */
final class Palette
{
    /**
     * The 50–950 scales of every brand colour, as uppercase hex.
     *
     * @var array<string, array<int, string>>
     */
    public const array DEFAULTS = [
        'primary' => [50 => '#EFFAFC', 100 => '#D8F2F6', 200 => '#B3E4EA', 300 => '#85CFD7', 400 => '#55B1BC', 500 => '#2B959F', 600 => '#0E7C86', 700 => '#03666F', 800 => '#025158', 900 => '#013F44', 950 => '#00292D'],
        'secondary' => [50 => '#F0FBF4', 100 => '#DBF5E5', 200 => '#BAEACD', 300 => '#90D6AF', 400 => '#65BB8D', 500 => '#429F71', 600 => '#2D875C', 700 => '#1F6F4A', 800 => '#145839', 900 => '#0B432A', 950 => '#022B19'],
        'accent' => [50 => '#FFF6EC', 100 => '#FFEEDA', 200 => '#FFDBB0', 300 => '#F6C27F', 400 => '#E1A350', 500 => '#C8892B', 600 => '#AB710E', 700 => '#8C5A01', 800 => '#6D4500', 900 => '#513300', 950 => '#321E00'],
        'sand' => [50 => '#FAF7F2', 100 => '#F3F0E9', 200 => '#E7E2DB', 300 => '#D6D1C8', 400 => '#A8A299', 500 => '#767169', 600 => '#5C5851', 700 => '#47433D', 800 => '#33302A', 900 => '#24211C', 950 => '#13100C'],
        'ink' => [50 => '#F5F8FC', 100 => '#ECF0F6', 200 => '#DEE3EB', 300 => '#CBD2DC', 400 => '#9BA4B0', 500 => '#697380', 600 => '#4F5967', 700 => '#3A4553', 800 => '#27313F', 900 => '#1B2430', 950 => '#09111C'],
        'gray' => [50 => '#FAF7F2', 100 => '#F3F0E9', 200 => '#E5E2DD', 300 => '#D1D2CB', 400 => '#9EA59F', 500 => '#697573', 600 => '#4F5B5F', 700 => '#3D444E', 800 => '#27313F', 900 => '#1B2430', 950 => '#09111C'],
    ];

    /**
     * The step of each scale that holds the brand colour itself. Custom colours chosen in
     * BrandingSettings are pinned at the same step, so the palette keeps its role.
     *
     * @var array<string, int>
     */
    public const array ANCHORS = [
        'primary' => 600,
        'secondary' => 700,
        'accent' => 500,
        'sand' => 50,
        'ink' => 900,
    ];

    /**
     * @var list<int>
     */
    public const array STEPS = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];

    /**
     * The 50–950 scale of a brand colour.
     *
     * @return array<int, string>
     */
    public static function scale(string $name): array
    {
        return self::DEFAULTS[$name] ?? throw new InvalidArgumentException("Unknown brand colour [{$name}].");
    }

    /**
     * One shade of a brand colour, as uppercase hex.
     */
    public static function hex(string $name, int $step): string
    {
        return self::scale($name)[$step] ?? throw new InvalidArgumentException("Unknown step [{$step}] of brand colour [{$name}].");
    }

    /**
     * The brand colour itself (the shade at its anchor step).
     */
    public static function anchor(string $name): string
    {
        $step = self::ANCHORS[$name] ?? throw new InvalidArgumentException("Brand colour [{$name}] has no anchor step.");

        return self::hex($name, $step);
    }

    /**
     * `#RRGGBB` in uppercase for a 3- or 6-digit hex colour (with or without `#`), or null when the value is not one.
     */
    public static function normalizeHex(string $value): ?string
    {
        $value = ltrim(trim($value), '#');

        if (preg_match('/^[0-9a-f]{3}$/i', $value) === 1) {
            $value = $value[0].$value[0].$value[1].$value[1].$value[2].$value[2];
        }

        if (preg_match('/^[0-9a-f]{6}$/i', $value) !== 1) {
            return null;
        }

        return '#'.strtoupper($value);
    }
}
