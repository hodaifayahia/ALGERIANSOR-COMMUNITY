<?php

use App\Enums\PublicPageKey;
use App\Models\PublicPage;
use App\Settings\PublicSiteSettings;
use Database\Seeders\PublicSiteSeeder;

/*
 * X-Robots-Tag (contract §4.2): noindex everywhere except the indexable public pages of an indexable environment;
 * the Filament panels too.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

it('marks public pages noindex in an environment that is not indexable', function (): void {
    config(['asr.public_site.indexable' => null]);

    $this->get('/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('lets indexable public and legal pages be indexed when the environment allows it', function (string $url): void {
    config(['asr.public_site.indexable' => true]);

    $this->get($url)->assertOk()->assertHeaderMissing('X-Robots-Tag');
})->with(['/', '/fr/about', '/en/privacy', '/cookies']);

it('honours the public site settings switch', function (): void {
    config(['asr.public_site.indexable' => true]);
    PublicSiteSettings::fake(['indexable' => false]);

    $this->get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('honours the page switch of a builder page', function (): void {
    config(['asr.public_site.indexable' => true]);
    PublicPage::for(PublicPageKey::About)->update(['is_indexable' => false]);

    $this->get('/fr/about')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/fr/impact')->assertHeaderMissing('X-Robots-Tag');
});

it('marks every other response noindex', function (string $url): void {
    config(['asr.public_site.indexable' => true]);

    $this->get($url)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with([
    'login' => ['/login'],
    'fact sheet (utility page)' => ['/media-kit/fact-sheet'],
    'partner form' => ['/partners/apply'],
    'guest redirect of a signed-in page' => ['/dashboard'],
    'unsigned preview' => ['/preview/home'],
]);

it('marks Filament panel responses noindex', function (string $path): void {
    config(['asr.public_site.indexable' => true]);

    $this->get($path)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with(['/admin', '/student', '/teacher', '/partner']);
