<?php

use App\Settings\BrandingSettings;
use App\Settings\GeneralSettings;
use Inertia\Ssr\Gateway;
use Inertia\Ssr\Response as SsrResponse;

/*
 * Inertia root view of the public site and the account pages (resources/views/app.blade.php).
 */

/**
 * Binds an SSR gateway answering every page with the given response (null: SSR off or down).
 */
function rootViewSsrGateway(?SsrResponse $response): void
{
    app()->instance(Gateway::class, new class($response) implements Gateway
    {
        public function __construct(private ?SsrResponse $response) {}

        /**
         * @param  array<string, mixed>  $page
         */
        public function dispatch(array $page): ?SsrResponse
        {
            return $this->response;
        }
    });
}

it('keeps the per-page title of the server-side render as the only document title', function (): void {
    rootViewSsrGateway(new SsrResponse('<title inertia="">X · ASR</title>', '<div id="app"></div>'));

    $html = (string) $this->get(route('home'))->assertOk()->getContent();

    expect(substr_count($html, '<title'))->toBe(1)
        ->and($html)->toContain('<title inertia="">X · ASR</title>');
});

it('falls back to the site name as the only title when the server-side render gives none', function (?string $ssrHead): void {
    rootViewSsrGateway($ssrHead === null ? null : new SsrResponse($ssrHead, '<div id="app"></div>'));

    $html = (string) $this->get(route('home'))->assertOk()->getContent();

    expect(substr_count($html, '<title'))->toBe(1)
        ->and($html)->toContain('<title inertia>'.e(GeneralSettings::translatedOrDefault('site_name', 'ar')).'</title>');
})->with([
    'SSR off or down' => [null],
    'an SSR head without a title' => ['<meta name="description" content="X">'],
]);

it('colours the browser interface with the primary brand colour in effect', function (array $branding, string $themeColor): void {
    BrandingSettings::fake($branding);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<meta name="theme-color" content="'.$themeColor.'">', false);
})->with([
    'the bundled teal by default' => [[], '#0E7C86'],
    'the colour chosen in the branding settings' => [['primary_color' => '#7A1F5C'], '#7A1F5C'],
]);

it('lets the body inherit the font stack of the page language', function (): void {
    $response = $this->withSession(['locale' => 'ar'])->get(route('home'));

    $response->assertOk();
    expect($response->getContent())->toContain('<html lang="ar" dir="rtl">')
        ->toMatch('/<body\b[^>]*\bclass="[^"]*"/')
        ->not->toMatch('/<body\b[^>]*\bclass="[^"]*\bfont-(sans|serif|mono|arabic|display)\b/');
});
