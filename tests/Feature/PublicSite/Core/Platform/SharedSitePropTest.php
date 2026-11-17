<?php

use App\Enums\Locale;
use App\Models\Institution;
use App\Settings\GeneralSettings;
use App\Settings\PublicSiteSettings;
use App\Support\PublicSite\SiteChrome;
use Database\Seeders\PublicSiteSeeder;
use Inertia\Testing\AssertableInertia;

/*
 * The shared `site` prop (contract §4.4): localized URLs, navigation, contact, company and university, app status,
 * flags and analytics consent.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

it('shares the site chrome with the shape of the contract', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('site', fn (AssertableInertia $site): AssertableInertia => $site
                ->hasAll([
                    'demo', 'indexable', 'urls', 'alternates', 'suggested_locale', 'nav', 'module_nav', 'contact', 'social',
                    'company', 'footer', 'app', 'features', 'modules', 'analytics',
                ])
                ->where('demo', false)
                ->where('indexable', false)
                ->where('module_nav', [
                    ['key' => 'events', 'url' => url('/events')],
                    ['key' => 'projects', 'url' => url('/projects')],
                    ['key' => 'incubator', 'url' => url('/incubator')],
                    ['key' => 'talents', 'url' => url('/talents')],
                    ['key' => 'news', 'url' => url('/news')],
                ])
                ->where('urls.home', url('/'))
                ->where('urls.about', url('/about'))
                ->where('urls.fact_sheet', url('/media-kit/fact-sheet'))
                ->where('urls.register', route('register'))
                ->where('urls.login', route('login'))
                ->where('nav.0', ['key' => 'about', 'url' => url('/about')])
                ->has('nav', 7)
                ->where('alternates', ['ar' => url('/'), 'fr' => url('/fr'), 'en' => url('/en')])
                ->where('company.university.name', 'جامعة غرداية')
                ->where('company.university.logo', null)
                ->where('app.status', 'prerelease')
                ->where('app.download_url', null)
                ->where('analytics.consent', 'unset')
                ->where('analytics.consent_cookie', 'asr_consent')
                ->etc()));
});

it('gives the URLs and alternates of the current locale', function (): void {
    $this->get('/fr/about')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('site.urls.about', url('/fr/about'))
            ->where('site.urls.privacy', url('/fr/privacy'))
            ->where('site.alternates', ['ar' => url('/about'), 'fr' => url('/fr/about'), 'en' => url('/en/about')]));
});

it('shares no alternates off the localized public pages', function (): void {
    $this->get(route('partners.apply.create'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('site.alternates', []));
});

it('treats Global Privacy Control and Do Not Track as a refusal', function (string $header): void {
    $this->withHeader($header, '1')
        ->get('/')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('site.analytics.consent', 'denied'));
})->with(['Sec-GPC', 'DNT']);

it('reads the consent cookie of the current notice version only', function (): void {
    $this->withUnencryptedCookie('asr_consent', config('asr.privacy.analytics_consent_version').':granted')
        ->get('/')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('site.analytics.consent', 'granted'));

    $this->withUnencryptedCookie('asr_consent', '2001-01:granted')
        ->get('/')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('site.analytics.consent', 'unset'));
});

it('leaves unsafe or placeholder social links and contact values out', function (): void {
    GeneralSettings::fake([
        'contact_email' => '[TO FILL: public contact email address of the programme]',
        'social_links' => [
            'email' => 'asr@univ-ghardaia.dz',
            'youtube' => 'javascript:alert(1)',
            'facebook' => 'https://www.facebook.com/asr',
            'x' => '[TO FILL: X (Twitter) account URL]',
            'instagram' => null,
            'tiktok' => '//evil.test',
        ],
    ]);

    $this->get('/')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('site.contact.email', null)
            ->where('site.social', [
                ['network' => 'email', 'url' => 'mailto:asr@univ-ghardaia.dz'],
                ['network' => 'facebook', 'url' => 'https://www.facebook.com/asr'],
            ]));
});

it('shares the university as recorded on the primary institution', function (): void {
    Institution::primary()->update(['website' => 'https://www.univ-ghardaia.dz']);

    $this->get('/en')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('site.company.university.name', 'University of Ghardaïa')
            ->where('site.company.university.url', 'https://www.univ-ghardaia.dz'));
});

it('caches the request-independent part per locale and content version', function (): void {
    $this->get('/')->assertOk();

    expect(cache()->has(SiteChrome::cacheKey(Locale::Ar)))->toBeTrue()
        ->and(cache()->has(SiteChrome::cacheKey(Locale::Fr)))->toBeFalse();
});

it('shares the footer texts and the Play Store link of the public site settings', function (): void {
    PublicSiteSettings::fake([
        'footer_about' => ['ar' => 'نص', 'fr' => 'Texte', 'en' => null],
        'play_store_url' => 'javascript:alert(1)',
    ]);

    $this->get('/fr')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('site.footer.about', 'Texte')
            ->where('site.app.play_store_url', null));
});
