<?php

use App\Enums\LegalPageKey;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Support\PublicSite\Seo\OgImageRenderer;
use App\Support\PublicSite\Seo\PageSeoBuilder;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;

/*
 * `php artisan asr:og-images` (App\Console\Commands\GenerateOgImagesCommand): pre-renders the Open Graph image of every
 * public and legal page in the three locales, reuses the files already rendered, and degrades to the default image
 * (exit 0, warning) where Pango cannot draw Arabic. `--default` regenerates the bundled fallback PNG.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
    Storage::fake('public');
});

function ogPagesPerLocale(): int
{
    return count(PublicPageKey::cases()) + count(LegalPageKey::cases());
}

it('renders every public and legal page in the three locales when Pango works, else keeps the default image', function (): void {
    $renderer = app(OgImageRenderer::class);
    $expected = ogPagesPerLocale() * count(Locale::cases());

    if ($renderer->canRender()) {
        $this->artisan('asr:og-images')
            ->expectsOutputToContain("Open Graph images ready: {$expected}, failed: 0.")
            ->assertSuccessful();

        expect(Storage::disk('public')->allFiles('og'))->toHaveCount($expected);
    } else {
        $this->artisan('asr:og-images')
            ->expectsOutputToContain('Open Graph images cannot be rendered here')
            ->assertSuccessful();

        expect(Storage::disk('public')->allFiles('og'))->toBe([]);
    }
});

it('succeeds without rendering anything when Pango or the Arabic glyphs are missing', function (): void {
    $this->partialMock(OgImageRenderer::class, function (MockInterface $mock): void {
        $mock->shouldReceive('canRender')->andReturnFalse();
        $mock->shouldNotReceive('render');
    });

    $this->artisan('asr:og-images')
        ->expectsOutputToContain('pages use the default image')
        ->assertSuccessful();

    expect(Storage::disk('public')->allFiles('og'))->toBe([]);
});

it('asks for one image per page and locale and reports the count', function (): void {
    $expected = ogPagesPerLocale() * count(Locale::cases());
    $requested = [];

    $this->partialMock(OgImageRenderer::class, function (MockInterface $mock) use (&$requested): void {
        $mock->shouldReceive('canRender')->andReturnTrue();
        $mock->shouldReceive('render')
            ->andReturnUsing(function (string $page, Locale $locale, string $title, string $siteName) use (&$requested): string {
                expect($title)->not->toBe('')->and($siteName)->not->toBe('');
                $requested[] = "{$locale->value}/{$page}";

                return "https://example.test/og/{$locale->value}/{$page}.png";
            });
    });

    $this->artisan('asr:og-images')
        ->expectsOutputToContain("Open Graph images ready: {$expected}, failed: 0.")
        ->assertSuccessful();

    expect($requested)->toHaveCount($expected)
        ->toContain('ar/home', 'fr/about', 'en/contact', 'ar/privacy', 'fr/terms', 'en/cookies')
        ->and(array_unique($requested))->toHaveCount($expected);
});

it('reuses an image that was already rendered', function (): void {
    $seo = app(PageSeoBuilder::class);
    $cachedPath = app(OgImageRenderer::class)->relativePath(
        'about',
        Locale::Fr,
        $seo->titleFor(PublicPageKey::About, Locale::Fr),
        $seo->siteName(Locale::Fr),
    );
    Storage::disk('public')->put($cachedPath, 'png');
    $expected = ogPagesPerLocale() * count(Locale::cases());
    $rendered = [];

    $this->partialMock(OgImageRenderer::class, function (MockInterface $mock) use (&$rendered): void {
        $mock->shouldReceive('canRender')->andReturnTrue();
        $mock->shouldReceive('render')
            ->andReturnUsing(function (string $page, Locale $locale) use (&$rendered): string {
                $rendered[] = "{$locale->value}/{$page}";

                return 'https://example.test/og.png';
            });
    });

    $this->artisan('asr:og-images')
        ->expectsOutputToContain("Open Graph images ready: {$expected}, failed: 0.")
        ->assertSuccessful();

    expect($rendered)->toHaveCount($expected - 1)
        ->not->toContain('fr/about')
        ->toContain('ar/about', 'en/about')
        ->and(Storage::disk('public')->get($cachedPath))->toBe('png');
});

it('fails when a page cannot be rendered', function (): void {
    $expected = ogPagesPerLocale() * count(Locale::cases());

    $this->partialMock(OgImageRenderer::class, function (MockInterface $mock): void {
        $mock->shouldReceive('canRender')->andReturnTrue();
        $mock->shouldReceive('render')
            ->andReturnUsing(fn (string $page, Locale $locale): ?string => $page === 'impact' && $locale === Locale::En
                ? null
                : 'https://example.test/og.png');
    });

    $this->artisan('asr:og-images')
        ->expectsOutputToContain('Open Graph images ready: '.($expected - 1).', failed: 1.')
        ->assertFailed();
});

it('regenerates the bundled default image with --default', function (): void {
    $this->partialMock(OgImageRenderer::class, function (MockInterface $mock): void {
        $mock->shouldReceive('renderDefault')->once()->with(public_path(OgImageRenderer::FALLBACK_ASSET))->andReturnTrue();
        $mock->shouldNotReceive('render');
    });

    $this->artisan('asr:og-images', ['--default' => true])
        ->expectsOutputToContain('Generated '.OgImageRenderer::FALLBACK_ASSET.'.')
        ->assertSuccessful();
});

it('fails with --default when the default image cannot be written', function (): void {
    $this->partialMock(OgImageRenderer::class, function (MockInterface $mock): void {
        $mock->shouldReceive('renderDefault')->once()->andReturnFalse();
    });

    $this->artisan('asr:og-images', ['--default' => true])
        ->expectsOutputToContain('The default Open Graph image could not be generated.')
        ->assertFailed();
});
