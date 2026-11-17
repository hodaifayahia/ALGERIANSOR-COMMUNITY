<?php

/**
 * Generates the source images of the ASR Android app in mobile/resources/ from the site logo
 * (public/images/brand/logo.png) with PHP Imagick, locally (no external service):
 *
 *   icon.png              1024² legacy icon: logo on a white disc over primary-600 (#0E7C86)
 *   icon-foreground.png   1024² adaptive foreground: white disc + logo inside the 66 % safe zone, transparent around
 *   icon-background.png   1024² adaptive background: solid #0E7C86
 *   splash.png            2732² logo on a white rounded card, centred on #0E7C86
 *   splash-dark.png       2732² same on #013F44
 *
 * Usage (from the repository root): php mobile/scripts/generate-assets.php
 * Then: cd mobile && npm run assets   (writes the Android mipmaps/splash drawables)
 */
if (! extension_loaded('imagick')) {
    fwrite(STDERR, "The imagick extension is required.\n");
    exit(1);
}

$root = dirname(__DIR__, 2);
$out = dirname(__DIR__).'/resources';
$primary = '#0E7C86';
$primaryDark = '#013F44';

if (! is_dir($out) && ! mkdir($out, 0755, true)) {
    fwrite(STDERR, "Cannot create {$out}.\n");
    exit(1);
}

$logo = new Imagick($root.'/public/images/brand/logo.png');
$logo->setImageBackgroundColor(new ImagickPixel('transparent'));
$logo->trimImage(0);
$logo->setImagePage(0, 0, 0, 0);
// Drop the tagline under the emblem: unreadable at icon size.
$emblem = clone $logo;
$emblem->cropImage($logo->getImageWidth(), (int) round($logo->getImageHeight() * 0.86), 0, 0);
$emblem->trimImage(0);
$emblem->setImagePage(0, 0, 0, 0);

/**
 * @param  non-empty-string  $color
 */
function canvas(int $size, string $color): Imagick
{
    $image = new Imagick;
    $image->newImage($size, $size, new ImagickPixel($color));
    $image->setImageFormat('png');

    return $image;
}

function fitted(Imagick $source, int $box): Imagick
{
    $copy = clone $source;
    $copy->resizeImage($box, $box, Imagick::FILTER_LANCZOS, 1, true);

    return $copy;
}

function centre(Imagick $target, Imagick $layer): void
{
    $x = (int) (($target->getImageWidth() - $layer->getImageWidth()) / 2);
    $y = (int) (($target->getImageHeight() - $layer->getImageHeight()) / 2);
    $target->compositeImage($layer, Imagick::COMPOSITE_OVER, $x, $y);
}

/**
 * White disc with the emblem inside, on a transparent square.
 */
function badge(Imagick $emblem, int $size, int $diameter): Imagick
{
    $badge = canvas($size, 'transparent');
    $draw = new ImagickDraw;
    $draw->setFillColor(new ImagickPixel('#FFFFFF'));
    $draw->circle($size / 2, $size / 2, $size / 2 + $diameter / 2, $size / 2);
    $badge->drawImage($draw);
    centre($badge, fitted($emblem, (int) round($diameter * 0.72)));

    return $badge;
}

// Adaptive icon: the launcher mask keeps the central 66 % (72 dp of 108 dp).
$foreground = badge($emblem, 1024, 640);
$foreground->writeImage($out.'/icon-foreground.png');

canvas(1024, $primary)->writeImage($out.'/icon-background.png');

$icon = canvas(1024, $primary);
centre($icon, badge($emblem, 1024, 860));
$icon->writeImage($out.'/icon.png');

foreach (['splash.png' => $primary, 'splash-dark.png' => $primaryDark] as $file => $background) {
    $splash = canvas(2732, $background);
    $card = canvas(1000, 'transparent');
    $draw = new ImagickDraw;
    $draw->setFillColor(new ImagickPixel('#FFFFFF'));
    $draw->roundRectangle(0, 0, 999, 999, 120, 120);
    $card->drawImage($draw);
    centre($card, fitted($logo, 820));
    centre($splash, $card);
    $splash->writeImage($out.'/'.$file);
}

echo "Assets written to {$out}\n";
