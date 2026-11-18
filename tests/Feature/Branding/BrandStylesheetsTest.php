<?php

/*
 * The brand stylesheets (resources/css/brand, resources/css/filament/theme.css) bundle everything they use.
 */

function brandStylesheet(string $path): string
{
    return (string) file_get_contents(resource_path($path));
}

test('the fonts are bundled from the @fontsource packages of the project', function (): void {
    preg_match_all("/@import '([^']+)';/", brandStylesheet('css/brand/fonts.css'), $matches);

    $packages = array_keys(json_decode((string) file_get_contents(base_path('package.json')), true)['devDependencies']);

    // Phase 3 (contract §10.6): Inter stays an import; Noto Sans Arabic is declared on its Arabic subset file
    // (tests/Feature/PublicSite/Frontend/FontSubsetTest.php checks the details).
    preg_match_all("/url\\('([^']+)'\\)/", brandStylesheet('css/brand/fonts.css'), $urls);

    $families = collect($urls[1])
        ->map(fn (string $url): string => (string) preg_replace('#^(\.\./)+node_modules/(@fontsource[^/]*/[^/]+)/files/.+$#', '$2', $url))
        ->unique()->sort()->values()->all();

    expect($matches[1])->toBe(['@fontsource-variable/inter/wght.css'])
        ->and($families)->toBe(['@fontsource-variable/noto-sans-arabic'])
        ->and($packages)->toContain('@fontsource-variable/noto-sans-arabic', '@fontsource-variable/inter')
        ->and($packages)->not->toContain('@fontsource/ibm-plex-sans-arabic', '@fontsource/amiri');

    foreach ($urls[1] as $url) {
        expect(file_exists(resource_path('css/brand/'.$url)))->toBeTrue("{$url} does not exist");
    }
});

test('the brand tokens import the fonts', function (): void {
    expect(brandStylesheet('css/brand/tokens.css'))->toContain("@import './fonts.css';");
});

test('no brand stylesheet loads anything from another site', function (string $path): void {
    expect(brandStylesheet($path))
        ->not->toMatch('/@import\s+(url\()?["\']?https?:/i')
        ->not->toMatch('/url\(\s*["\']?(https?:)?\/\//i')
        ->not->toContain('fonts.googleapis.com')
        ->not->toContain('fonts.bunny.net');
})->with([
    'css/brand/fonts.css',
    'css/brand/tokens.css',
    'css/brand/base.css',
    'css/filament/theme.css',
]);
