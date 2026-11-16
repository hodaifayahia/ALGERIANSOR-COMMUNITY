<?php

use App\Enums\AccountStatus;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use Inertia\Testing\AssertableInertia;

/*
 * Public shell pages: the minimal home page, the privacy and terms summaries, and the pending account page.
 */

it('renders the home page with the hero texts of the settings', function (): void {
    $this->withHeader('Accept-Language', 'ar')
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Home')
            ->where('hero.title', HomepageSettings::defaults()['hero_title']['ar'])
            ->where('hero.subtitle', HomepageSettings::defaults()['hero_subtitle']['ar'])
            ->where('hero.primary_cta', 'انضمّ بصفتك طالبًا')
            ->where('hero.secondary_cta', 'استكشف المبادرات'));
});

it('renders the hero texts in the visitor language', function (): void {
    HomepageSettings::fake(['hero_title' => ['ar' => 'عنوان', 'fr' => 'Titre', 'en' => '']]);

    $this->withSession(['locale' => 'en'])
        ->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('hero.title', 'عنوان'));

    $this->withSession(['locale' => 'fr'])
        ->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('hero.title', 'Titre'));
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
            ->where('contactEmail', null));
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
    $teacher = User::factory()->pending()->teacher()->create();

    $this->actingAs($teacher)
        ->get(route('account.pending'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('supportEmail', null));
});
