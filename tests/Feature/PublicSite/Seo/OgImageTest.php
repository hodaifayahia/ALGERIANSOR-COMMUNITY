<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Support\PublicSite\Seo\OgImageRenderer;
use App\Support\PublicSite\Seo\PageSeoBuilder;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\Storage;

/*
 * Open Graph images (contract §5.4, ADR P3-I): render with Pango when it works and draws Arabic glyphs, else the
 * fallback chain; escaped markup; cached files reused; known keys never throttled; unknown keys 404.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
    Storage::fake('public');
});

it('renders a 1200×630 PNG when Pango works, else redirects to the default image', function (): void {
    $renderer = app(OgImageRenderer::class);
    $response = $this->get('/og/ar/home.png')->assertRedirect();
    $location = (string) $response->headers->get('Location');

    if ($renderer->canRender()) {
        $files = Storage::disk('public')->allFiles('og/ar');
        $size = getimagesizefromstring((string) Storage::disk('public')->get($files[0]));

        expect($files)->toHaveCount(1)
            ->and($location)->toBe(Storage::disk('public')->url($files[0]))
            ->and([$size[0], $size[1], $size['mime']])->toBe([1200, 630, 'image/png']);
    } else {
        expect($location)->toBe(asset(OgImageRenderer::FALLBACK_ASSET))
            ->and(Storage::disk('public')->allFiles('og'))->toBe([]);
    }
});

it('detects missing Arabic glyphs with the tofu probe', function (): void {
    $renderer = app(OgImageRenderer::class);

    if ($renderer->pangoAvailable() && $renderer->probe()) {
        // Pango draws «بيت» differently from private-use code points: Arabic glyphs are available.
        expect($renderer->canRender())->toBeTrue();
    } else {
        // Without a working Pango coder (or without Arabic glyphs) nothing is rendered: the fallback chain is used.
        expect($renderer->canRender())->toBeFalse()
            ->and($renderer->render('home', Locale::Ar, 'عنوان', 'ASR'))->toBeNull();
    }
});

it('escapes admin-entered text before it enters the Pango markup', function (): void {
    $markup = app(OgImageRenderer::class)->markup('<b>Title & "more"</b>', 40, '#1b2430');

    expect($markup)->toContain('&lt;b&gt;Title &amp; &quot;more&quot;&lt;/b&gt;')
        ->and($markup)->not->toContain('<b>')
        ->and($markup)->toStartWith('<span font_family="IBM Plex Sans Arabic"');
});

it('reuses an already generated file', function (): void {
    $renderer = app(OgImageRenderer::class);
    $seo = app(PageSeoBuilder::class);
    $path = $renderer->relativePath('about', Locale::Fr, $seo->titleFor(PublicPageKey::About, Locale::Fr), $seo->siteName(Locale::Fr));
    Storage::disk('public')->put($path, 'png');

    $this->get('/og/fr/about.png')->assertRedirect(Storage::disk('public')->url($path));
});

it('changes the file name when the title changes', function (): void {
    $renderer = app(OgImageRenderer::class);

    expect($renderer->relativePath('home', Locale::Ar, 'A', 'ASR'))
        ->toStartWith('og/ar/home-')
        ->toEndWith('.png')
        ->not->toBe($renderer->relativePath('home', Locale::Ar, 'B', 'ASR'));
});

it('serves legal pages and answers 404 for unknown keys', function (): void {
    $this->get('/og/en/privacy.png')->assertRedirect();
    $this->get('/og/en/unknown.png')->assertNotFound();
    $this->get('/og/de/home.png')->assertNotFound();
});

it('never throttles known keys but limits unknown ones', function (): void {
    foreach (range(1, 65) as $attempt) {
        $this->get('/og/ar/impact.png')->assertRedirect();
    }

    foreach (range(1, 60) as $attempt) {
        $this->get('/og/ar/nothing_here.png')->assertNotFound();
    }

    $this->get('/og/ar/nothing_here.png')->assertTooManyRequests();
});

it('regenerates the bundled default image', function (): void {
    $target = sys_get_temp_dir().'/asr-og-default-'.uniqid().'.png';

    expect(app(OgImageRenderer::class)->renderDefault($target))->toBeTrue();

    $size = getimagesize($target);
    unlink($target);

    expect([$size[0], $size[1], $size['mime']])->toBe([1200, 630, 'image/png'])
        ->and(getimagesize(public_path(OgImageRenderer::FALLBACK_ASSET))[0])->toBe(1200);
});
