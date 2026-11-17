<?php

namespace App\Support\PublicSite;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * QR code of the app download URL as inline SVG (contract §2.4), used by the app showcase and app download sections,
 * rendered locally with bacon/bacon-qr-code (the renderer setup of Fortify's TwoFactorAuthenticatable): no third-party
 * QR service. Dark modules on white with a quiet zone, so phones scan it in light and dark themes alike.
 */
final class AppQrCode
{
    public const int MIN_SIZE = 96;

    public const int MAX_SIZE = 1024;

    public static function svg(string $url, int $size = 200): string
    {
        $size = max(self::MIN_SIZE, min(self::MAX_SIZE, $size));

        $svg = (new Writer(
            new ImageRenderer(
                new RendererStyle($size, 2, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(27, 36, 48))),
                new SvgImageBackEnd,
            ),
        ))->writeString($url);

        // Drop the XML declaration so the markup can be embedded.
        return trim(substr($svg, (int) strpos($svg, "\n") + 1));
    }
}
