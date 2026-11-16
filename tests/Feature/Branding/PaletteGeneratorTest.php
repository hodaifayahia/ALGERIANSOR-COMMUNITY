<?php

use App\Support\Brand\Oklch;
use App\Support\Brand\Palette;
use App\Support\Brand\PaletteGenerator;

/*
 * App\Support\Brand\PaletteGenerator: 50–950 scales derived from a colour chosen in BrandingSettings.
 */

dataset('chosen colours', [
    'purple at 600' => ['#7A2E8C', 600],
    'palm green at 700' => ['#1F6F4A', 700],
    'ochre at 500' => ['#C8892B', 500],
    'light sky at 300' => ['#7CC6F0', 300],
    'navy at 900' => ['#102A43', 900],
    'neutral grey at 500' => ['#808080', 500],
    'pale rose at 50' => ['#FFF1F1', 50],
    'near black at 950' => ['#1A0F0A', 950],
]);

/**
 * OKLCH lightness of each step of a scale, from 50 to 950.
 *
 * @param  array<int, string>  $scale
 * @return list<float>
 */
function brandGeneratedLightness(array $scale): array
{
    return array_values(array_map(static fn (string $hex): float => Oklch::fromHex($hex)->lightness, $scale));
}

it('returns the eleven steps from 50 to 950 as uppercase hex colours', function (string $hex, int $anchor): void {
    $scale = PaletteGenerator::generate($hex, $anchor);

    expect(array_keys($scale))->toBe([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950])
        ->and($scale)->each->toMatch('/^#[0-9A-F]{6}$/');
})->with('chosen colours');

it('keeps the chosen colour at the anchor step', function (string $hex, int $anchor): void {
    expect(PaletteGenerator::generate(strtolower($hex), $anchor)[$anchor])->toBe($hex);
})->with('chosen colours');

it('makes the lightness decrease at every step from 50 to 950', function (string $hex, int $anchor): void {
    $lightness = brandGeneratedLightness(PaletteGenerator::generate($hex, $anchor));

    foreach (range(1, 10) as $index) {
        expect($lightness[$index])->toBeLessThan($lightness[$index - 1]);
    }
})->with('chosen colours');

it('never makes a step lighter than the one before it, even around white or black', function (string $hex, int $anchor): void {
    $lightness = brandGeneratedLightness(PaletteGenerator::generate($hex, $anchor));

    foreach (range(1, 10) as $index) {
        expect($lightness[$index])->toBeLessThanOrEqual($lightness[$index - 1] + 0.000001);
    }
})->with([
    'white at 600' => ['#FFFFFF', 600],
    'black at 500' => ['#000000', 500],
]);

it('rebuilds the contract scales from their anchors to within 0.01 of lightness', function (string $name): void {
    $generated = PaletteGenerator::generate(Palette::anchor($name), Palette::ANCHORS[$name]);

    foreach (Palette::scale($name) as $step => $hex) {
        expect(abs(Oklch::fromHex($generated[$step])->lightness - Oklch::fromHex($hex)->lightness))->toBeLessThan(0.01);
    }
})->with(['primary', 'secondary', 'accent']);

it('rejects values that are not hex colours and unknown steps', function (string $hex, int $anchor): void {
    expect(fn (): array => PaletteGenerator::generate($hex, $anchor))->toThrow(InvalidArgumentException::class);
})->with([
    'colour name' => ['teal', 500],
    'unknown step' => ['#0E7C86', 550],
]);
