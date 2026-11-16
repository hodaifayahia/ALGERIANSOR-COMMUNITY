<?php

use App\Settings\BrandingSettings;

/*
 * Inertia root view of the public site and the account pages (resources/views/app.blade.php).
 */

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
