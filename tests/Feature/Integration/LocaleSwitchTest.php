<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Http\Middleware\SetLocale;
use Inertia\Testing\AssertableInertia;

/*
 * Cross-module: the language switcher of the panels' user menu (B1) goes through locale.switch (Core), which
 * saves the member's preference; every panel then flips its direction (Filament) and the public site follows,
 * on later sessions too (SetLocale prefers the member's language).
 */

it('remembers the language a member picks in the user menu and flips the panel direction', function (): void {
    $student = createUser(Role::Student, ['locale' => Locale::Ar]);

    $page = $this->actingAs($student)->get('/student');

    $page->assertOk()->assertSee(route('locale.switch', ['locale' => 'en']), false);
    expect($page->getContent())->toMatch('/<html\s+lang="ar"\s+dir="rtl"/');

    $this->withHeader('Referer', url('/student'))
        ->get(route('locale.switch', ['locale' => 'en']))
        ->assertRedirect(url('/student'));

    expect($student->refresh()->locale)->toBe(Locale::En);

    $page = $this->get('/student');
    $page->assertOk()->assertSee(__('navigation.pages.profile', [], 'en'));
    expect($page->getContent())->toMatch('/<html\s+lang="en"\s+dir="ltr"/');

    // A later session (another device, an Arabic browser) keeps the member's choice, in the panels and on the site.
    $this->flushSession();
    $this->app['auth']->forgetGuards();

    $page = $this->actingAs($student->fresh())
        ->withHeader('Accept-Language', 'ar')
        ->get('/student');

    expect($page->getContent())->toMatch('/<html\s+lang="en"\s+dir="ltr"/');

    // The member's saved language is an explicit choice: the unprefixed home sends them to /en (ADR P3-A).
    $this->get('/')->assertRedirect(url('/en'));

    $this->get('/en')
        ->assertSee('<html lang="en" dir="ltr">', false)
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('app.locale', 'en')
            ->where('app.direction', 'ltr'));

    // Switching back to Arabic flips everything back to right-to-left.
    $this->get(route('locale.switch', ['locale' => 'ar']))->assertSessionHas(SetLocale::SESSION_KEY, 'ar');

    expect($student->refresh()->locale)->toBe(Locale::Ar)
        ->and($this->get('/student')->getContent())->toMatch('/<html\s+lang="ar"\s+dir="rtl"/');
});
