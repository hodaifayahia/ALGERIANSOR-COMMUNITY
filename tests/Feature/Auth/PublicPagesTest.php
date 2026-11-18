<?php

use App\Enums\AccountStatus;
use App\Models\User;
use App\Settings\GeneralSettings;
use Database\Seeders\PublicSiteSeeder;
use Inertia\Testing\AssertableInertia;

/*
 * Public shell pages: the section-builder home page (Phase 3), the privacy and terms summaries, and the pending
 * account page.
 */

it('renders the home page from the section builder, hero first', function (): void {
    $this->seed(PublicSiteSeeder::class);

    $this->withHeader('Accept-Language', 'ar')
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('public/Page')
            ->where('pageKey', 'home')
            ->where('sections.0.type', 'hero')
            ->where('seo.canonical', url('/')));
});

it('renders the home page in the language of its URL', function (): void {
    $this->seed(PublicSiteSeeder::class);

    $this->get(route('fr.home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('app.locale', 'fr')
            ->where('seo.canonical', url('/fr')));

    $this->withSession(['locale' => 'en'])
        ->get(route('home'))
        ->assertRedirect(route('en.home'));
});

it('renders the privacy summary with the consent version and retention period', function (): void {
    GeneralSettings::fake(['contact_email' => 'asr@univ-ghardaia.dz']);

    $this->get(route('privacy'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('legal/Privacy')
            ->where('consentVersion', config('asr.privacy.consent_version'))
            ->where('purgeAfterDays', 30)
            ->where('contactEmail', 'asr@univ-ghardaia.dz'));
});

it('renders the terms summary', function (): void {
    $this->get(route('terms'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('legal/Terms')
            ->where('consentVersion', config('asr.privacy.consent_version'))
            ->where('contactEmail', GeneralSettings::OWNER_CONTACT_EMAIL));
});

it('gives the pending page the account details and the support address', function (): void {
    GeneralSettings::fake(['contact_email' => 'asr@univ-ghardaia.dz']);
    $teacher = User::factory()->pending()->teacher()->create();

    $this->actingAs($teacher)
        ->get(route('account.pending'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('account/Pending')
            ->where('account.status', AccountStatus::Pending->value)
            ->where('account.email', $teacher->email)
            ->where('account.email_verified', true)
            ->where('supportEmail', 'asr@univ-ghardaia.dz'));
});

it('leaves the support address out when none is configured', function (): void {
    GeneralSettings::fake(['contact_email' => null]);
    $teacher = User::factory()->pending()->teacher()->create();

    $this->actingAs($teacher)
        ->get(route('account.pending'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('supportEmail', null));
});
