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

    expect($matches[1])->toBe([
        '@fontsource/ibm-plex-sans-arabic/300.css',
        '@fontsource/ibm-plex-sans-arabic/400.css',
        '@fontsource/ibm-plex-sans-arabic/500.css',
        '@fontsource/ibm-plex-sans-arabic/600.css',
        '@fontsource/ibm-plex-sans-arabic/700.css',
        '@fontsource-variable/inter/wght.css',
        '@fontsource/amiri/400.css',
        '@fontsource/amiri/700.css',
    ])->and($packages)->toContain('@fontsource/ibm-plex-sans-arabic', '@fontsource-variable/inter', '@fontsource/amiri');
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
