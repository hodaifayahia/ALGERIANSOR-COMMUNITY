<?php

use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;

/*
 * resources/views/app.blade.php preloads the above-the-fold Arabic font subsets (Phase 3 contract §10.1, §10.6):
 * only on Arabic pages, only from a production build whose manifest lists the files, and nothing else. The test
 * points the public path at a temporary directory holding a manifest, so the shared build is never touched.
 */

const FRONTEND_PRELOADED_FONTS = [
    'node_modules/@fontsource/ibm-plex-sans-arabic/files/ibm-plex-sans-arabic-arabic-400-normal.woff2',
    'node_modules/@fontsource/ibm-plex-sans-arabic/files/ibm-plex-sans-arabic-arabic-700-normal.woff2',
];

/**
 * A temporary public directory with a Vite manifest listing the entry points of the root view and the given font
 * files.
 *
 * @param  list<string>  $fonts
 */
function frontendPublicPathWithManifest(array $fonts): string
{
    $directory = sys_get_temp_dir().'/asr-font-preload-'.bin2hex(random_bytes(6));
    $manifest = [
        'resources/css/app.css' => ['file' => 'assets/app.css', 'src' => 'resources/css/app.css', 'isEntry' => true],
        'resources/js/app.ts' => ['file' => 'assets/app.js', 'src' => 'resources/js/app.ts', 'isEntry' => true],
        'resources/js/pages/public/Page.vue' => ['file' => 'assets/Page.js', 'src' => 'resources/js/pages/public/Page.vue', 'isEntry' => true],
    ];

    foreach ($fonts as $index => $font) {
        $manifest[$font] = ['file' => "assets/font-{$index}.woff2", 'src' => $font];
    }

    File::ensureDirectoryExists("{$directory}/build");
    File::put("{$directory}/build/manifest.json", (string) json_encode($manifest));

    return $directory;
}

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
    $this->originalPublicPath = public_path();

    // The real Vite helper (tests run without it), reading the temporary manifest.
    $this->withVite();
    Vite::clearResolvedInstance();
});

afterEach(function (): void {
    if (isset($this->temporaryPublicPath)) {
        File::deleteDirectory($this->temporaryPublicPath);
    }

    app()->usePublicPath($this->originalPublicPath);
});

it('preloads the Arabic regular and bold subsets on Arabic pages of a production build', function (): void {
    $this->temporaryPublicPath = frontendPublicPathWithManifest(FRONTEND_PRELOADED_FONTS);
    app()->usePublicPath($this->temporaryPublicPath);

    $html = $this->get('/')->assertOk()->getContent();

    expect(substr_count($html, 'as="font"'))->toBe(2)
        ->and($html)->toContain('<link rel="preload" href="'.asset('build/assets/font-0.woff2').'" as="font" type="font/woff2" crossorigin>')
        ->and($html)->toContain('<link rel="preload" href="'.asset('build/assets/font-1.woff2').'" as="font" type="font/woff2" crossorigin>');
});

it('preloads no font on French and English pages', function (string $path): void {
    $this->temporaryPublicPath = frontendPublicPathWithManifest(FRONTEND_PRELOADED_FONTS);
    app()->usePublicPath($this->temporaryPublicPath);

    expect($this->get($path)->assertOk()->getContent())->not->toContain('as="font"');
})->with(['/fr', '/en/about']);

it('skips a font the build does not list and preloads nothing without a build', function (): void {
    $this->temporaryPublicPath = frontendPublicPathWithManifest([FRONTEND_PRELOADED_FONTS[0]]);
    app()->usePublicPath($this->temporaryPublicPath);

    expect(substr_count($this->get('/')->assertOk()->getContent(), 'as="font"'))->toBe(1);

    File::delete("{$this->temporaryPublicPath}/build/manifest.json");

    expect($this->get('/')->assertOk()->getContent())->not->toContain('as="font"');
});

it('adds only font preloads of bundled subset files to the root view', function (): void {
    $view = (string) file_get_contents(resource_path('views/app.blade.php'));

    preg_match_all('/<link\b[^>]*rel="preload"[^>]*>/', $view, $links);
    preg_match_all("~'(node_modules/[^']+)'~", $view, $files);

    expect($links[0])->toBe(['<link rel="preload" href="{{ $fontUrl }}" as="font" type="font/woff2" crossorigin>'])
        ->and($files[1])->toBe(FRONTEND_PRELOADED_FONTS);

    $fontsCss = (string) file_get_contents(resource_path('css/brand/fonts.css'));

    foreach (FRONTEND_PRELOADED_FONTS as $font) {
        expect(file_exists(base_path($font)))->toBeTrue("{$font} does not exist")
            ->and($fontsCss)->toContain('../../../'.$font);
    }
});
