<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Http\Middleware\SetLocale;
use Database\Seeders\PublicSiteSeeder;
use STS\FilamentImpersonate\ImpersonateManager;

/*
 * GET /locale/{locale} (locale.switch): stores the choice, then goes back to a page of this site only.
 */

it('stores the visitor choice in the session and goes back to the previous page', function (): void {
    $this->withHeader('Referer', url('/partners/apply?tab=team'))
        ->get(route('locale.switch', 'fr'))
        ->assertRedirect(url('/partners/apply?tab=team'))
        ->assertSessionHas(SetLocale::SESSION_KEY, 'fr');
});

it('goes back to a localized public page in the chosen language (Phase 3 P3-A)', function (): void {
    $this->withHeader('Referer', url('/about?tab=team'))
        ->get(route('locale.switch', 'fr'))
        ->assertRedirect(url('/fr/about?tab=team'));

    $this->withHeader('Referer', url('/fr/about'))
        ->get(route('locale.switch', 'en'))
        ->assertRedirect(url('/en/about'));

    $this->withHeader('Referer', url('/en'))
        ->get(route('locale.switch', 'ar'))
        ->assertRedirect(url('/'));
});

it('saves the language as the preference of a signed-in member', function (): void {
    $student = createUser(Role::Student, ['locale' => Locale::Ar]);

    $this->actingAs($student)
        ->withHeader('Referer', url('/student'))
        ->get(route('locale.switch', 'en'))
        ->assertRedirect(url('/student'))
        ->assertSessionHas(SetLocale::SESSION_KEY, 'en');

    expect($student->refresh()->locale)->toBe(Locale::En);
});

it('keeps the member preference when an impersonating administrator switches the language', function (): void {
    $admin = createUser(Role::Admin);
    $student = createUser(Role::Student, ['locale' => Locale::Ar]);

    $this->actingAs($student)
        ->withSession([ImpersonateManager::SESSION_KEY => $admin->getKey()])
        ->withHeader('Referer', url('/student'))
        ->get(route('locale.switch', 'fr'))
        ->assertRedirect(url('/student'))
        ->assertSessionHas(SetLocale::SESSION_KEY, 'fr');

    expect($student->refresh()->locale)->toBe(Locale::Ar);
});

it('rejects unsupported languages', function (string $locale): void {
    $this->get("/locale/{$locale}")
        ->assertNotFound()
        ->assertSessionMissing(SetLocale::SESSION_KEY);
})->with(['de', 'AR', 'ar-DZ', 'xx']);

it('never redirects to another site', function (string $referer): void {
    // The home page of the chosen language (Phase 3: `/fr`).
    $this->withHeader('Referer', $referer)
        ->get(route('locale.switch', 'fr'))
        ->assertRedirect(url('/fr'))
        ->assertSessionHas(SetLocale::SESSION_KEY, 'fr');
})->with([
    'another host' => ['https://evil.example/phishing'],
    'protocol-relative URL' => ['//evil.example/phishing'],
    'host prefix trick' => ['http://localhost:8000.evil.example/'],
    'credentials trick' => ['http://localhost:8000@evil.example/'],
    'script URL' => ['javascript:alert(1)'],
]);

it('falls back to the previous page recorded in the session when the referer is foreign', function (): void {
    $this->withSession(['_previous' => ['url' => url('/student/privacy')]])
        ->withHeader('Referer', 'https://evil.example/')
        ->get(route('locale.switch', 'ar'))
        ->assertRedirect(url('/student/privacy'));
});

it('goes to the home page of the chosen language when there is no page to go back to', function (): void {
    $this->get(route('locale.switch', 'en'))->assertRedirect(url('/en'));
    $this->get(route('locale.switch', 'ar'))->assertRedirect(url('/'));
});

it('does not go back to another language switch', function (): void {
    $this->withHeader('Referer', route('locale.switch', 'fr'))
        ->get(route('locale.switch', 'en'))
        ->assertRedirect(url('/en'));
});

it('asks Inertia for a full page visit so the page direction changes too', function (): void {
    $this->withHeaders([...inertiaHeaders(), 'Referer' => url('/fr/about')])
        ->get(route('locale.switch', 'ar'))
        ->assertConflict()
        ->assertHeader('X-Inertia-Location', url('/about'))
        ->assertSessionHas(SetLocale::SESSION_KEY, 'ar');
});

it('makes the next pages render in the chosen language and direction', function (string $chosen, string $browser, string $direction): void {
    $this->seed(PublicSiteSeeder::class);
    $this->get(route('locale.switch', $chosen));

    // The unprefixed (Arabic) home redirects to the chosen language's URL (Phase 3 P3-A).
    $this->followingRedirects();

    $response = $this->withHeader('Accept-Language', $browser)
        ->get('/')
        ->assertOk();

    expect($response->getContent())->toMatch("/<html[^>]*\\blang=\"{$chosen}\"[^>]*\\bdir=\"{$direction}\"/");
})->with([
    'French' => ['fr', 'ar', 'ltr'],
    'Arabic' => ['ar', 'fr', 'rtl'],
]);
