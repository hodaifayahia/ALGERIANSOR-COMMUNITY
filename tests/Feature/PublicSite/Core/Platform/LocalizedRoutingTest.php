<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Http\Middleware\SetLocale;
use Database\Seeders\PublicSiteSeeder;
use Inertia\Testing\AssertableInertia;

/*
 * Localized public routes (contract P3-A, §4.1, §4.2): Arabic unprefixed, French under /fr, English under /en; the URL
 * decides the locale; an explicit French or English choice redirects the Arabic URL, Accept-Language never does.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

it('renders the builder pages in the locale of their URL', function (string $url, string $pageKey, string $locale, string $direction): void {
    $response = $this->get($url)->assertOk();

    $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('public/Page', false)
        ->where('pageKey', $pageKey)
        ->where('app.locale', $locale)
        ->where('app.direction', $direction)
        ->where('preview', null)
        ->has('sections')
        ->has('seo.canonical'));

    expect($response->getContent())->toContain("<html lang=\"{$locale}\" dir=\"{$direction}\">");
})->with([
    'Arabic home' => ['/', 'home', 'ar', 'rtl'],
    'French home' => ['/fr', 'home', 'fr', 'ltr'],
    'English about' => ['/en/about', 'about', 'en', 'ltr'],
    'Arabic for students' => ['/for-students', 'for_students', 'ar', 'rtl'],
    'French media kit' => ['/fr/media-kit', 'media_kit', 'fr', 'ltr'],
]);

it('renders the legal pages in every locale', function (): void {
    $this->get('/fr/privacy')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('legal/Privacy', false)
            ->where('app.locale', 'fr')
            ->has('seo')
            ->has('privacy.retention'));

    $this->get('/en/cookies')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('legal/Cookies', false)
        ->where('app.locale', 'en'));
});

it('answers 404 for an unknown locale prefix', function (string $url): void {
    $this->get($url)->assertNotFound();
})->with(['/de/about', '/ar/about', '/fr/unknown']);

it('names the localized routes with the locale prefix', function (): void {
    expect(route('about'))->toBe(url('/about'))
        ->and(route('fr.about'))->toBe(url('/fr/about'))
        ->and(route('en.home'))->toBe(url('/en'))
        ->and(route('fr.media-kit.fact-sheet'))->toBe(url('/fr/media-kit/fact-sheet'));
});

it('redirects the Arabic URL to the language the visitor chose explicitly, query kept', function (): void {
    $this->withSession([SetLocale::SESSION_KEY => 'fr'])
        ->get('/about?tab=team')
        ->assertRedirect(url('/fr/about?tab=team'));

    $this->withSession([SetLocale::SESSION_KEY => 'en'])
        ->get('/')
        ->assertRedirect(url('/en'));
});

it('never redirects on Accept-Language alone and suggests the browser language instead', function (): void {
    $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9')
        ->get('/about')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('app.locale', 'ar')
            ->where('site.suggested_locale', 'fr'));
});

it('makes no suggestion once the visitor has chosen a language', function (): void {
    $this->withSession([SetLocale::SESSION_KEY => 'ar'])
        ->withHeader('Accept-Language', 'fr')
        ->get('/about')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('site.suggested_locale', null));
});

it('redirects a member whose saved language is English', function (): void {
    $this->actingAs(createUser(Role::Student, ['locale' => Locale::En]))
        ->get('/impact')
        ->assertRedirect(url('/en/impact'));
});

it('remembers the locale of a public page a guest visits, but never writes a member preference', function (): void {
    $this->get('/fr/about')->assertOk()->assertSessionHas(SetLocale::SESSION_KEY, 'fr');

    $student = createUser(Role::Student, ['locale' => Locale::Ar]);

    $this->actingAs($student)->get('/en/about')->assertOk();

    expect($student->refresh()->locale)->toBe(Locale::Ar);
});

it('does not redirect Inertia partial reloads', function (): void {
    $this->withSession([SetLocale::SESSION_KEY => 'fr'])
        ->withHeaders([...inertiaHeaders(), 'X-Inertia-Partial-Component' => 'public/Page', 'X-Inertia-Partial-Data' => 'sections'])
        ->get('/about')
        ->assertOk();
});

it('keeps form posts and utility endpoints unprefixed', function (): void {
    expect(route('contact.store'))->toBe(url('/contact'))
        ->and(route('newsletter.subscribe'))->toBe(url('/newsletter'))
        ->and(route('tracking.store'))->toBe(url('/_t'))
        ->and(route('app.download'))->toBe(url('/app/download'))
        ->and(route('sitemap'))->toBe(url('/sitemap.xml'))
        ->and(route('robots'))->toBe(url('/robots.txt'));
});

it('switches language from a localized page to the same page in the chosen locale', function (): void {
    $this->withHeader('Referer', url('/fr/about?tab=team'))
        ->get(route('locale.switch', 'en'))
        ->assertRedirect(url('/en/about?tab=team'))
        ->assertSessionHas(SetLocale::SESSION_KEY, 'en');

    $this->withHeader('Referer', url('/en/for-partners'))
        ->get(route('locale.switch', 'ar'))
        ->assertRedirect(url('/for-partners'));
});
