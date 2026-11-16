<?php

/*
 * Regenerates the bundled brand assets (owner: branding & theme). Run it from the project root;
 * it needs PHP's Imagick extension and nothing else:
 *
 *     bash scripts/run php scripts/brand/generate-assets.php
 *
 * - public/images/brand/logo.png and logo.webp: resources/images/brand/algeriansor-logo.jpg with its
 *   outer white background made transparent. The background is flood-filled from the image border with
 *   a fuzz factor (JPEG noise), so white areas enclosed by the artwork, such as the white lettering of
 *   ALGERIANSOR and COMMUNITY, stay opaque. The result is trimmed and resized to 600 px wide; the PNG
 *   (the fallback, and the format e-mail clients read) is reduced to 256 colours.
 * - public/favicon.svg: the hand-made square mark (the brown "A" and the green "C" arc of the logo on a
 *   white rounded plate), written from the geometry below.
 * - public/favicon.ico (16, 32 and 48 px) and public/apple-touch-icon.png (180 px, opaque): the same
 *   geometry drawn with ImagickDraw (ImageMagick's built-in SVG reader does not draw stroked paths).
 *
 * resources/views/components/brand/mark.blade.php inlines the same SVG elements; keep them identical.
 * When the logo size changes, update BrandAssets::LOGO_WIDTH and LOGO_HEIGHT (printed below).
 */

declare(strict_types=1);

if (! extension_loaded('imagick')) {
    fwrite(STDERR, "The imagick PHP extension is required.\n");
    exit(1);
}

const LOGO_WIDTH = 600;

/** Share of the quantum range within which a pixel counts as background white. */
const BACKGROUND_FUZZ = 0.12;

const ICO_SIZES = [16, 32, 48];

const TOUCH_ICON_SIZE = 180;

/** Share of the touch icon covered by the mark (iOS rounds the corners itself). */
const TOUCH_ICON_MARK_SCALE = 0.86;

/*
 * Mark geometry, in a 64 × 64 box. The "A" is an 8-unit stroke from the left foot up to the apex and
 * down the right leg, which turns into the brown lower arc of the "C" (centre 42.5,35, radius 13);
 * the green upper arc starts hidden under the right leg. The apex tip is also drawn as a triangle,
 * so renderers that bevel instead of mitring the join still show a pointed "A".
 */
const MARK_PLATE = '#FFFFFF';
const MARK_BROWN = '#621704';
const MARK_GREEN = '#17B20D';
const MARK_STROKE = 8;
const MARK_RADIUS = 13;
const MARK_GREEN_ARC = [[29.52, 35.68], [54.28, 29.51]];
const MARK_BROWN_LINE = [[9, 58], [24, 17], [31.24, 41.5]];
const MARK_BROWN_ARC_END = [54.28, 40.49];
const MARK_APEX = [[20.24, 15.63], [24.4, 4.26], [27.84, 15.87]];

$root = dirname(__DIR__, 2);
$quantum = (float) Imagick::getQuantumRange()['quantumRangeLong'];

/**
 * @param  list<array{float|int, float|int}>  $points
 */
function svgPoints(array $points): string
{
    return implode(' ', array_map(static fn (array $point): string => $point[0].' '.$point[1], $points));
}

function markSvg(): string
{
    $arc = 'A'.MARK_RADIUS.' '.MARK_RADIUS.' 0 0 ';

    $lines = [
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">',
        '    <rect width="64" height="64" rx="14" fill="'.MARK_PLATE.'"/>',
        '    <g fill="none" stroke-width="'.MARK_STROKE.'">',
        '        <path stroke="'.MARK_GREEN.'" d="M'.svgPoints([MARK_GREEN_ARC[0]]).$arc.'1 '.svgPoints([MARK_GREEN_ARC[1]]).'"/>',
        '        <path stroke="'.MARK_BROWN.'" d="M'.svgPoints(MARK_BROWN_LINE).$arc.'0 '.svgPoints([MARK_BROWN_ARC_END]).'"/>',
        '    </g>',
        '    <path fill="'.MARK_BROWN.'" d="M'.svgPoints(MARK_APEX).'Z"/>',
        '</svg>',
    ];

    return implode("\n", $lines)."\n";
}

/**
 * Draws the mark as a transparent square image of the given size.
 */
function drawMark(int $size): Imagick
{
    $image = new Imagick;
    $image->newImage($size, $size, new ImagickPixel('transparent'));
    $image->setImageFormat('png32');

    $draw = new ImagickDraw;
    $draw->scale($size / 64, $size / 64);

    $draw->setStrokeOpacity(0);
    $draw->setFillColor(new ImagickPixel(MARK_PLATE));
    $draw->roundRectangle(0, 0, 64, 64, 14, 14);

    $draw->setFillOpacity(0);
    $draw->setStrokeOpacity(1);
    $draw->setStrokeWidth(MARK_STROKE);
    $draw->setStrokeLineCap(Imagick::LINECAP_BUTT);
    $draw->setStrokeLineJoin(Imagick::LINEJOIN_MITER);

    [$greenStart, $greenEnd] = MARK_GREEN_ARC;
    $draw->setStrokeColor(new ImagickPixel(MARK_GREEN));
    $draw->pathStart();
    $draw->pathMoveToAbsolute($greenStart[0], $greenStart[1]);
    $draw->pathEllipticArcAbsolute(MARK_RADIUS, MARK_RADIUS, 0, false, true, $greenEnd[0], $greenEnd[1]);
    $draw->pathFinish();

    [$foot, $apex, $legEnd] = MARK_BROWN_LINE;
    $draw->setStrokeColor(new ImagickPixel(MARK_BROWN));
    $draw->pathStart();
    $draw->pathMoveToAbsolute($foot[0], $foot[1]);
    $draw->pathLineToAbsolute($apex[0], $apex[1]);
    $draw->pathLineToAbsolute($legEnd[0], $legEnd[1]);
    $draw->pathEllipticArcAbsolute(MARK_RADIUS, MARK_RADIUS, 0, false, false, MARK_BROWN_ARC_END[0], MARK_BROWN_ARC_END[1]);
    $draw->pathFinish();

    $draw->setStrokeOpacity(0);
    $draw->setFillOpacity(1);
    $draw->setFillColor(new ImagickPixel(MARK_BROWN));
    $draw->polygon(array_map(static fn (array $point): array => ['x' => $point[0], 'y' => $point[1]], MARK_APEX));

    $image->drawImage($draw);

    return $image;
}

// 1. Transparent logo.
$logo = new Imagick($root.'/resources/images/brand/algeriansor-logo.jpg');
$logo->setImageAlphaChannel(Imagick::ALPHACHANNEL_SET);

// A 1 px white frame connects every part of the outer background, so one fill from a corner reaches all of it.
$logo->borderImage(new ImagickPixel('white'), 1, 1);
$logo->floodfillPaintImage(
    new ImagickPixel('transparent'),
    BACKGROUND_FUZZ * $quantum,
    new ImagickPixel('white'),
    0,
    0,
    false,
    Imagick::CHANNEL_ALL,
);
$logo->shaveImage(1, 1);
$logo->trimImage(0);
$logo->setImagePage(0, 0, 0, 0);
$logo->resizeImage(LOGO_WIDTH, 0, Imagick::FILTER_LANCZOS, 1);
$logo->stripImage();

$brandDirectory = $root.'/public/images/brand';

if (! is_dir($brandDirectory) && ! mkdir($brandDirectory, 0755, true) && ! is_dir($brandDirectory)) {
    fwrite(STDERR, "Cannot create {$brandDirectory}.\n");
    exit(1);
}

// 256 colours keep the artwork intact and divide the PNG by four (it stays RGBA, with soft edges).
$png = clone $logo;
$png->quantizeImage(256, Imagick::COLORSPACE_SRGB, 0, false, false);
$png->setImageFormat('png32');
$png->setOption('png:compression-level', '9');
$png->writeImage($brandDirectory.'/logo.png');

$webp = clone $logo;
$webp->setImageFormat('webp');
$webp->setImageCompressionQuality(80);
$webp->setOption('webp:alpha-quality', '100');
$webp->setOption('webp:method', '6');
$webp->writeImage($brandDirectory.'/logo.webp');

printf("logo.png / logo.webp: %d x %d\n", $logo->getImageWidth(), $logo->getImageHeight());

// 2. The mark: SVG favicon, ICO favicon and touch icon.
file_put_contents($root.'/public/favicon.svg', markSvg());

$master = drawMark(1024);

$ico = new Imagick;

foreach (ICO_SIZES as $size) {
    $frame = clone $master;
    $frame->resizeImage($size, $size, Imagick::FILTER_LANCZOS, 1);
    $ico->addImage($frame);
}

$ico->setFormat('ico');
$ico->writeImages($root.'/public/favicon.ico', true);

$markSize = (int) round(TOUCH_ICON_SIZE * TOUCH_ICON_MARK_SCALE);
$offset = intdiv(TOUCH_ICON_SIZE - $markSize, 2);

$mark = clone $master;
$mark->resizeImage($markSize, $markSize, Imagick::FILTER_LANCZOS, 1);

$touchIcon = new Imagick;
$touchIcon->newImage(TOUCH_ICON_SIZE, TOUCH_ICON_SIZE, new ImagickPixel(MARK_PLATE));
$touchIcon->compositeImage($mark, Imagick::COMPOSITE_OVER, $offset, $offset);
$touchIcon->setImageAlphaChannel(Imagick::ALPHACHANNEL_REMOVE);
$touchIcon->setImageFormat('png24');
$touchIcon->stripImage();
$touchIcon->writeImage($root.'/public/apple-touch-icon.png');

echo 'favicon.svg; favicon.ico: '.implode(', ', ICO_SIZES).' px; apple-touch-icon.png: '.TOUCH_ICON_SIZE." px\n";
