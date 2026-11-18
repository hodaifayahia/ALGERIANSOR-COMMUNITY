<?php

/*
 * The Tailwind brand tokens keep the names and the palette fixed by the Phase 1 contract (§6),
 * and the shared Filament theme is the one Vite builds.
 */

/**
 * @return array<string, array<string, string>>
 */
function brandContractPalette(): array
{
    return [
        'primary' => ['50' => '#EFFAFC', '100' => '#D8F2F6', '200' => '#B3E4EA', '300' => '#85CFD7', '400' => '#55B1BC', '500' => '#2B959F', '600' => '#0E7C86', '700' => '#03666F', '800' => '#025158', '900' => '#013F44', '950' => '#00292D'],
        'secondary' => ['50' => '#F0FBF4', '100' => '#DBF5E5', '200' => '#BAEACD', '300' => '#90D6AF', '400' => '#65BB8D', '500' => '#429F71', '600' => '#2D875C', '700' => '#1F6F4A', '800' => '#145839', '900' => '#0B432A', '950' => '#022B19'],
        'accent' => ['50' => '#FFF6EC', '100' => '#FFEEDA', '200' => '#FFDBB0', '300' => '#F6C27F', '400' => '#E1A350', '500' => '#C8892B', '600' => '#AB710E', '700' => '#8C5A01', '800' => '#6D4500', '900' => '#513300', '950' => '#321E00'],
        'sand' => ['50' => '#FAF7F2', '100' => '#F3F0E9', '200' => '#E7E2DB', '300' => '#D6D1C8', '400' => '#A8A299', '500' => '#767169', '600' => '#5C5851', '700' => '#47433D', '800' => '#33302A', '900' => '#24211C', '950' => '#13100C'],
        'ink' => ['50' => '#F5F8FC', '100' => '#ECF0F6', '200' => '#DEE3EB', '300' => '#CBD2DC', '400' => '#9BA4B0', '500' => '#697380', '600' => '#4F5967', '700' => '#3A4553', '800' => '#27313F', '900' => '#1B2430', '950' => '#09111C'],
        'gray' => ['50' => '#FAF7F2', '100' => '#F3F0E9', '200' => '#E5E2DD', '300' => '#D1D2CB', '400' => '#9EA59F', '500' => '#697573', '600' => '#4F5B5F', '700' => '#3D444E', '800' => '#27313F', '900' => '#1B2430', '950' => '#09111C'],
    ];
}

function brandFile(string $path): string
{
    $contents = file_get_contents(dirname(__DIR__, 3).'/'.$path);

    expect($contents)->toBeString("{$path} must exist");

    return (string) $contents;
}

test('the brand tokens define the contract palette exactly', function (): void {
    preg_match_all('/--color-([a-z]+)-(\d+):\s*(#[0-9A-Fa-f]{6})\s*;/', brandFile('resources/css/brand/tokens.css'), $matches, PREG_SET_ORDER);

    $palette = [];

    foreach ($matches as [, $name, $shade, $hex]) {
        $palette[$name][$shade] = strtoupper($hex);
    }

    expect($palette)->toBe(brandContractPalette());
});

test('the brand tokens define the fonts, radii and shadows', function (string $token, ?string $value): void {
    $tokens = brandFile('resources/css/brand/tokens.css');

    expect($tokens)->toMatch('/'.preg_quote($token, '/').':\s*[^;]+;/');

    if ($value !== null) {
        expect($tokens)->toMatch('/'.preg_quote($token, '/').':\s*'.preg_quote($value, '/').';/');
    }
})->with([
    ['--font-sans', null],
    ['--font-arabic', null],
    ['--font-display', null],
    ['--radius-card', '1rem'],
    ['--radius-control', '0.75rem'],
    ['--shadow-soft', null],
    ['--shadow-card', null],
]);

test('the font stacks start with the bundled families', function (): void {
    $tokens = brandFile('resources/css/brand/tokens.css');

    expect($tokens)->toMatch("/--font-sans:\\s*'Inter Variable',\\s*'Noto Sans Arabic'/")
        ->toMatch("/--font-arabic:\\s*'Noto Sans Arabic',\\s*'Inter Variable'/")
        ->toMatch("/--font-display:\\s*'Noto Sans Arabic',\\s*'Inter Variable'/")
        ->not->toContain('IBM Plex')
        ->not->toContain('Amiri');
});

test('the base styles give Arabic text a 1.8 line height and provide the zellige pattern', function (): void {
    $base = brandFile('resources/css/brand/base.css');

    expect($base)->toContain('line-height: 1.8;')
        ->toContain('@utility bg-zellige')
        ->toContain(':focus-visible');
});

test('the shared Filament theme imports the tokens, the Filament theme and the base styles in that order', function (): void {
    $theme = brandFile('resources/css/filament/theme.css');

    $tokens = strpos($theme, "@import '../brand/tokens.css';");
    $filament = strpos($theme, "@import '../../../vendor/filament/filament/resources/css/theme.css';");
    $base = strpos($theme, "@import '../brand/base.css';");

    expect($tokens)->toBeInt()
        ->and($filament)->toBeGreaterThan($tokens)
        ->and($base)->toBeGreaterThan($filament)
        ->and($theme)->toContain("@source '../../../app/Filament/**/*';")
        ->toContain("@source '../../../resources/views/**/*';");
});

test('Vite builds the shared Filament theme instead of the admin-only one', function (): void {
    $root = dirname(__DIR__, 3);
    $viteConfig = file_exists($root.'/vite.config.ts') ? 'vite.config.ts' : 'vite.config.js';

    expect(brandFile($viteConfig))->toContain("'resources/css/filament/theme.css'")
        ->not->toContain('filament/admin/theme.css')
        ->and(file_exists($root.'/resources/css/filament/admin/theme.css'))->toBeFalse()
        ->and(file_exists($root.'/vendor/filament/filament/resources/css/theme.css'))->toBeTrue();
});
