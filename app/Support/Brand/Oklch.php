<?php

namespace App\Support\Brand;

use InvalidArgumentException;

/**
 * A colour in OKLCH, the polar form of Björn Ottosson's OKLab, with exact sRGB conversions.
 *
 * The palette generator works in this space because its lightness is perceptually uniform. Panels
 * receive these values as `oklch()` strings with enough precision to round-trip every brand hex:
 * Filament's own conversion keeps three decimals, which can move a shade by one step per channel.
 */
final readonly class Oklch
{
    /**
     * Values outside the sRGB cube by less than this are treated as inside it (float noise).
     */
    private const float GAMUT_EPSILON = 0.000001;

    public function __construct(
        public float $lightness,
        public float $chroma,
        public float $hue,
    ) {}

    public static function fromHex(string $hex): self
    {
        $normalized = Palette::normalizeHex($hex) ?? throw new InvalidArgumentException("[{$hex}] is not a hex colour.");

        return self::fromSrgb(
            hexdec(substr($normalized, 1, 2)) / 255,
            hexdec(substr($normalized, 3, 2)) / 255,
            hexdec(substr($normalized, 5, 2)) / 255,
        );
    }

    /**
     * Parse `oklch(L C H)` as written by toCss() or by Filament (L as a number or a percentage).
     */
    public static function fromCss(string $css): self
    {
        if (preg_match('/^oklch\(\s*([\d.]+)(%?)\s+([\d.]+)\s+([\d.]+)(?:deg)?\s*\)$/i', trim($css), $matches) !== 1) {
            throw new InvalidArgumentException("[{$css}] is not an oklch() colour.");
        }

        $lightness = (float) $matches[1];

        return new self(
            $matches[2] === '%' ? $lightness / 100 : $lightness,
            (float) $matches[3],
            (float) $matches[4],
        );
    }

    /**
     * @param  float  $red  Gamma-encoded sRGB channel, 0–1
     * @param  float  $green  Gamma-encoded sRGB channel, 0–1
     * @param  float  $blue  Gamma-encoded sRGB channel, 0–1
     */
    public static function fromSrgb(float $red, float $green, float $blue): self
    {
        $red = self::linearize($red);
        $green = self::linearize($green);
        $blue = self::linearize($blue);

        $long = 0.4122214708 * $red + 0.5363325363 * $green + 0.0514459929 * $blue;
        $medium = 0.2119034982 * $red + 0.6806995451 * $green + 0.1073969566 * $blue;
        $short = 0.0883024619 * $red + 0.2817188376 * $green + 0.6299787005 * $blue;

        $long = self::cubeRoot($long);
        $medium = self::cubeRoot($medium);
        $short = self::cubeRoot($short);

        $lightness = 0.2104542553 * $long + 0.7936177850 * $medium - 0.0040720468 * $short;
        $a = 1.9779984951 * $long - 2.4285922050 * $medium + 0.4505937099 * $short;
        $b = 0.0259040371 * $long + 0.7827717662 * $medium - 0.8086757660 * $short;

        $chroma = sqrt($a * $a + $b * $b);
        $hue = $chroma < 0.0000001 ? 0.0 : fmod(rad2deg(atan2($b, $a)) + 360.0, 360.0);

        return new self($lightness, $chroma, $hue);
    }

    public function withLightness(float $lightness): self
    {
        return new self($lightness, $this->chroma, $this->hue);
    }

    public function withChroma(float $chroma): self
    {
        return new self($this->lightness, $chroma, $this->hue);
    }

    /**
     * Gamma-encoded sRGB channels, unclamped (values outside 0–1 mean the colour is out of gamut).
     *
     * @return array{float, float, float}
     */
    public function toSrgb(): array
    {
        $radians = deg2rad($this->hue);
        $a = $this->chroma * cos($radians);
        $b = $this->chroma * sin($radians);

        $long = ($this->lightness + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $medium = ($this->lightness - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $short = ($this->lightness - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

        return [
            self::gammaEncode(4.0767416621 * $long - 3.3077115913 * $medium + 0.2309699292 * $short),
            self::gammaEncode(-1.2684380046 * $long + 2.6097574011 * $medium - 0.3413193965 * $short),
            self::gammaEncode(-0.0041960863 * $long - 0.7034186147 * $medium + 1.7076147010 * $short),
        ];
    }

    public function isInGamut(): bool
    {
        foreach ($this->toSrgb() as $channel) {
            if ($channel < -self::GAMUT_EPSILON || $channel > 1 + self::GAMUT_EPSILON) {
                return false;
            }
        }

        return true;
    }

    /**
     * The same lightness and hue with the largest chroma that fits in sRGB (binary search on chroma).
     */
    public function toGamut(): self
    {
        if ($this->isInGamut()) {
            return $this;
        }

        $low = 0.0;
        $high = $this->chroma;

        for ($iteration = 0; $iteration < 24; $iteration++) {
            $middle = ($low + $high) / 2;

            if ($this->withChroma($middle)->isInGamut()) {
                $low = $middle;
            } else {
                $high = $middle;
            }
        }

        return $this->withChroma($low);
    }

    /**
     * Uppercase `#RRGGBB` (channels clamped to the sRGB cube).
     */
    public function toHex(): string
    {
        return '#'.implode('', array_map(
            static fn (float $channel): string => sprintf('%02X', (int) round(max(0.0, min(1.0, $channel)) * 255)),
            $this->toSrgb(),
        ));
    }

    /**
     * `oklch(L C H)` with enough precision for an exact round trip to hex.
     */
    public function toCss(): string
    {
        return sprintf(
            'oklch(%s %s %s)',
            self::formatNumber($this->lightness, 5),
            self::formatNumber($this->chroma, 5),
            self::formatNumber($this->hue, 3),
        );
    }

    private static function linearize(float $channel): float
    {
        return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
    }

    private static function gammaEncode(float $channel): float
    {
        if ($channel <= 0.0031308) {
            return 12.92 * $channel;
        }

        return 1.055 * ($channel ** (1 / 2.4)) - 0.055;
    }

    private static function cubeRoot(float $value): float
    {
        return $value < 0 ? -((-$value) ** (1 / 3)) : $value ** (1 / 3);
    }

    private static function formatNumber(float $value, int $decimals): string
    {
        $formatted = rtrim(rtrim(number_format($value, $decimals, '.', ''), '0'), '.');

        return $formatted === '' || $formatted === '-0' ? '0' : $formatted;
    }
}
