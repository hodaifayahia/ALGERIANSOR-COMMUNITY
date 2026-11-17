<?php

use Symfony\Component\Finder\Finder;

/*
 * Font subsets (Phase 3 contract §10.4, §10.6): resources/css/brand/fonts.css bundles only the Arabic and Latin
 * subsets of IBM Plex Sans Arabic and Amiri, for the weights the templates use, plus Inter's variable `wght.css`
 * (whose faces carry unicode ranges). Every face keeps `font-display: swap` and declares a unicode range, so a
 * browser downloads a file only for the characters a page shows; no font comes from a third-party host.
 */

function frontendFontsCss(): string
{
    return (string) file_get_contents(base_path('resources/css/brand/fonts.css'));
}

/**
 * The @font-face blocks of fonts.css.
 *
 * @return list<array{family: string, weight: string, display: string|null, range: string|null, urls: list<string>}>
 */
function frontendFontFaces(): array
{
    preg_match_all('/@font-face\s*\{(.*?)\}/s', frontendFontsCss(), $blocks);

    return array_map(function (string $block): array {
        preg_match("/font-family:\s*'([^']+)'/", $block, $family);
        preg_match('/font-weight:\s*(\d+)/', $block, $weight);
        preg_match('/font-display:\s*([a-z]+)/', $block, $display);
        preg_match('/unicode-range:\s*([^;]+);/', $block, $range);
        preg_match_all("/url\('([^']+)'\)/", $block, $urls);

        return [
            'family' => $family[1] ?? '',
            'weight' => $weight[1] ?? '',
            'display' => $display[1] ?? null,
            'range' => isset($range[1]) ? trim($range[1]) : null,
            'urls' => $urls[1],
        ];
    }, $blocks[1]);
}

it('imports only Inter variable wght.css', function (): void {
    preg_match_all('/@import\s+["\']([^"\']+)["\']/', frontendFontsCss(), $imports);

    expect($imports[1])->toBe(['@fontsource-variable/inter/wght.css'])
        ->and(file_exists(base_path('node_modules/@fontsource-variable/inter/wght.css')))->toBeTrue();
});

it('declares only Arabic and Latin subset files that exist', function (): void {
    $faces = frontendFontFaces();

    expect($faces)->not->toBeEmpty();

    foreach ($faces as $face) {
        expect($face['urls'])->not->toBeEmpty();

        foreach ($face['urls'] as $url) {
            expect($url)->toMatch('#^\.\./\.\./\.\./node_modules/@fontsource/(ibm-plex-sans-arabic|amiri)/files/\1-(arabic|latin)-\d{3}-normal\.woff2?$#');

            $file = realpath(base_path('resources/css/brand').'/'.$url);

            expect($file)->not->toBeFalse("Missing font file {$url}");
        }
    }
});

it('keeps swap display and a unicode range on every face', function (): void {
    foreach (frontendFontFaces() as $face) {
        expect($face['display'])->toBe('swap')
            ->and($face['range'])->not->toBeNull()
            ->and($face['range'])->toMatch('/^U\+[0-9A-F]/');
    }
});

it('bundles the weights the templates use and no other', function (): void {
    $weights = static function (string $family, string $subset): array {
        $found = [];

        foreach (frontendFontFaces() as $face) {
            if ($face['family'] === $family && preg_match("/-{$subset}-\\d{3}-normal\\.woff2?$/", $face['urls'][0]) === 1) {
                $found[] = (int) $face['weight'];
            }
        }

        sort($found);

        return $found;
    };

    expect($weights('IBM Plex Sans Arabic', 'arabic'))->toBe([400, 500, 600, 700])
        ->and($weights('IBM Plex Sans Arabic', 'latin'))->toBe([400, 500, 600, 700])
        ->and($weights('Amiri', 'arabic'))->toBe([400, 700])
        ->and($weights('Amiri', 'latin'))->toBe([400]);

    // Weight utilities of the templates: thin…light (100–300) and extrabold/black (800–900) would need faces that
    // are not bundled; medium, semibold and bold must each be in use, or their faces should be dropped.
    $templates = Finder::create()->files()->in([base_path('resources/js'), base_path('resources/views')])
        ->name(['*.vue', '*.ts', '*.blade.php']);

    $used = [];

    foreach ($templates as $file) {
        preg_match_all('/(?<![\w-])font-(thin|extralight|light|normal|medium|semibold|bold|extrabold|black)(?![\w-])/', $file->getContents(), $matches);
        $used = [...$used, ...$matches[1]];
    }

    $used = array_unique($used);

    expect(array_intersect($used, ['thin', 'extralight', 'light', 'extrabold', 'black']))->toBe([])
        ->and($used)->toContain('medium', 'semibold', 'bold');
});

it('serves every font from this site', function (): void {
    expect(frontendFontsCss())->not->toMatch('~(?:https?:)?//(?:fonts\.googleapis|fonts\.gstatic|use\.typekit|fonts\.bunny)~i')
        ->and(frontendFontsCss())->not->toMatch('~url\(["\']?(?:https?:)?//~i');
});
