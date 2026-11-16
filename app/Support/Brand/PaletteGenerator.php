<?php

namespace App\Support\Brand;

use InvalidArgumentException;

/**
 * Derives a 50–950 scale from one hex colour, for brand colours chosen in BrandingSettings.
 *
 * Works in OKLCH: the given colour is kept exactly at the chosen step; the other steps follow the
 * lightness curve of the contract palettes, rescaled so that lightness decreases monotonically from
 * 50 to 950 around that colour, with the chroma tapered towards the light and dark ends and reduced
 * where needed to stay inside sRGB. The hue does not change.
 */
final class PaletteGenerator
{
    /**
     * Average OKLCH lightness of the primary, secondary and accent contract scales.
     *
     * @var array<int, float>
     */
    private const array LIGHTNESS = [
        50 => 0.9776, 100 => 0.9492, 200 => 0.8978, 300 => 0.8246, 400 => 0.7309, 500 => 0.6426,
        600 => 0.5634, 700 => 0.4868, 800 => 0.4112, 900 => 0.3415, 950 => 0.2556,
    ];

    /**
     * Chroma of each step relative to the most saturated one, from the same contract scales.
     *
     * @var array<int, float>
     */
    private const array CHROMA = [
        50 => 0.13, 100 => 0.28, 200 => 0.55, 300 => 0.80, 400 => 0.95, 500 => 1.00,
        600 => 0.95, 700 => 0.85, 800 => 0.72, 900 => 0.60, 950 => 0.46,
    ];

    /**
     * @param  string  $hex  The colour to keep at $anchor (3- or 6-digit hex)
     * @param  int  $anchor  The step that receives the colour itself
     * @return array<int, string> 11 uppercase `#RRGGBB` colours keyed by step (50…950)
     */
    public static function generate(string $hex, int $anchor = 500): array
    {
        $normalized = Palette::normalizeHex($hex) ?? throw new InvalidArgumentException("[{$hex}] is not a hex colour.");

        if (! array_key_exists($anchor, self::LIGHTNESS)) {
            throw new InvalidArgumentException("[{$anchor}] is not a palette step.");
        }

        $base = Oklch::fromHex($normalized);
        $anchorLightness = self::LIGHTNESS[$anchor];

        // The lightest and darkest targets, always beyond the base colour so the scale stays monotonic.
        $lightest = max(self::LIGHTNESS[50], $base->lightness + (1 - $base->lightness) * 0.6);
        $darkest = min(self::LIGHTNESS[950], $base->lightness * 0.6);

        $scale = [];

        foreach (self::LIGHTNESS as $step => $referenceLightness) {
            if ($step === $anchor) {
                $scale[$step] = $normalized;

                continue;
            }

            if ($step < $anchor) {
                $position = ($referenceLightness - $anchorLightness) / (self::LIGHTNESS[50] - $anchorLightness);
                $lightness = $base->lightness + $position * ($lightest - $base->lightness);
            } else {
                $position = ($anchorLightness - $referenceLightness) / ($anchorLightness - self::LIGHTNESS[950]);
                $lightness = $base->lightness - $position * ($base->lightness - $darkest);
            }

            // Never more saturated than the chosen colour: a pale or greyish colour keeps a pale or greyish scale.
            $chroma = $base->chroma * min(1.0, self::CHROMA[$step] / self::CHROMA[$anchor]);

            $scale[$step] = (new Oklch($lightness, $chroma, $base->hue))->toGamut()->toHex();
        }

        return $scale;
    }
}
