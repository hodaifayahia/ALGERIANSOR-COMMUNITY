<?php

use App\Filament\Admin\Pages\Settings\Support\BrandPalettePreview;

/*
 * Colour helpers of the branding page. Expected values come from docs/architecture/phase-1-contract.md §6:
 * the brand palette and the contrast of the checked pairs (rounded to two decimals there).
 */

it('measures the WCAG contrast of colour pairs', function (string $foreground, string $background, float $ratio): void {
    expect(BrandPalettePreview::contrastRatio($foreground, $background))->toEqualWithDelta($ratio, 0.01);
})->with([
    'white on primary-600' => ['#FFFFFF', '#0E7C86', 4.95],
    'white on secondary-700' => ['#FFFFFF', '#1F6F4A', 6.12],
    'ink-900 on accent-500' => ['#1B2430', '#C8892B', 5.27],
    'gray-500 on white' => ['#697573', '#FFFFFF', 4.78],
    'ink-900 on sand-50' => ['#1B2430', '#FAF7F2', 14.65],
    'black on white' => ['#000000', '#FFFFFF', 21.0],
    'a colour on itself' => ['#C8892B', '#C8892B', 1.0],
]);

it('grades contrast ratios with the WCAG text levels', function (float $ratio, string $level): void {
    expect(BrandPalettePreview::contrastLevel($ratio))->toBe($level);
})->with([
    [21.0, 'aaa'],
    [7.0, 'aaa'],
    [6.99, 'aa'],
    [4.5, 'aa'],
    [4.49, 'aa_large'],
    [3.0, 'aa_large'],
    [2.99, 'fail'],
    [1.0, 'fail'],
]);

it('shows ratios with two decimals and never rounds them up', function (float $ratio, string $shown): void {
    expect(BrandPalettePreview::formatRatio($ratio))->toBe($shown);
})->with([
    [4.4999, '4.49'],
    [4.5, '4.50'],
    [4.29, '4.29'],
    [21.0, '21.00'],
]);

it('normalises # followed by six hex digits and refuses anything else', function (?string $color, ?string $normalized): void {
    expect(BrandPalettePreview::normalizeHex($color))->toBe($normalized);
})->with([
    ['#0e7c86', '#0E7C86'],
    [' #c8892b ', '#C8892B'],
    ['0E7C86', null],
    ['#fff', null],
    ['#0E7C86FF', null],
    ['#GGGGGG', null],
    ['red', null],
    ['', null],
    [null, null],
]);

it('pins each brand colour at its anchor step', function (string $brandColor, int $step): void {
    expect(BrandPalettePreview::anchorStep($brandColor))->toBe($step);
})->with([
    ['primary', 600],
    ['secondary', 700],
    ['accent', 500],
]);

it('previews the contract palette while a colour keeps its contract value', function (): void {
    expect(BrandPalettePreview::scale('primary', '#0e7c86'))->toBe([
        50 => '#EFFAFC', 100 => '#D8F2F6', 200 => '#B3E4EA', 300 => '#85CFD7', 400 => '#55B1BC', 500 => '#2B959F',
        600 => '#0E7C86', 700 => '#03666F', 800 => '#025158', 900 => '#013F44', 950 => '#00292D',
    ]);
});

it('previews a derived scale with a custom colour at its anchor step', function (string $brandColor, string $color, int $step): void {
    $scale = BrandPalettePreview::scale($brandColor, $color);

    expect(array_keys($scale))->toBe([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950])
        ->and($scale[$step])->toBe($color);

    expect($scale)->each->toMatch('/^#[0-9A-F]{6}$/');
})->with([
    'primary' => ['primary', '#0B5F66', 600],
    'secondary' => ['secondary', '#2D875C', 700],
    'accent' => ['accent', '#E1A350', 500],
]);

it('refuses to build a scale for an invalid colour or brand colour', function (string $brandColor, string $color): void {
    BrandPalettePreview::scale($brandColor, $color);
})->throws(InvalidArgumentException::class)->with([
    'colour name' => ['primary', 'teal'],
    'unknown brand colour' => ['danger', '#0E7C86'],
]);
