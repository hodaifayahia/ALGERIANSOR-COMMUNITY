<?php

use App\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Cross-track journey of the help centre (Phase 11 contract §14 integrator): a partner opens "Help" from the user menu
 * of his panel (p11-engine), reads the partner guide (p11-content), searches «اتفاقية» and prints the quick-start sheet.
 */

it('takes a partner from the panel menu to the partner guide, the search and the print sheet', function (): void {
    actingAs(createUser(Role::Partner));

    $guideUrl = url('/help/partner');

    get('/partner')
        ->assertOk()
        ->assertSeeText(__('navigation.pages.help'))
        ->assertSee('href="'.$guideUrl.'"', false);

    get($guideUrl)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('help/Show', false)
            ->where('guide.key', 'partner')
            ->where('guide.title', __('help.guides.partner.title'))
            ->where('guide.print_url', $guideUrl.'/print')
            ->where('guide.html', fn (string $html): bool => str_contains($html, '<h2') && ! str_contains($html, '<script'))
            ->where('toc', fn ($toc): bool => count($toc) >= 2)
            ->where('related', fn ($related): bool => count($related) <= 4));

    get('/help?q='.urlencode('اتفاقية'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('help/Index', false)
            ->where('query', 'اتفاقية')
            ->where('results', fn ($results): bool => collect($results)->pluck('key')->contains('partner')));

    get($guideUrl.'/print')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('size: A4', false)
        ->assertSee('<html lang="ar" dir="rtl"', false)
        ->assertSee($guideUrl, false)
        ->assertSee('<svg', false);
});

it('serves the partner guide and its print sheet in French from the same menu once the locale is French', function (): void {
    actingAs(createUser(Role::Partner));
    app()->setLocale('fr');

    get('/fr/help/partner')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('help/Show', false)
            ->where('guide.title', __('help.guides.partner.title', [], 'fr')));

    get('/fr/help/partner/print')
        ->assertOk()
        ->assertSee('<html lang="fr" dir="ltr"', false);
});
