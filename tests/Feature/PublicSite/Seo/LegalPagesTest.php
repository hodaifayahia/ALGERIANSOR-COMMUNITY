<?php

use App\Settings\CompanyProfileSettings;
use Database\Seeders\PublicSiteSeeder;
use Inertia\Testing\AssertableInertia;

/*
 * Law 18-07 information duties (contract §10.8): the privacy notice gets every retention value from config and the
 * anchored "Law 18-07" section; the cookies notice lists every client-side store. Server props are asserted through
 * Inertia; the Vue pages are checked for using those props (no retention period typed in the copy).
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

function legalSource(string $file): string
{
    return (string) file_get_contents(resource_path("js/pages/legal/{$file}"));
}

it('passes every retention value from config to the privacy page', function (): void {
    config([
        'asr.privacy.contact_retention_days' => 400,
        'asr.privacy.contact_trash_days' => 31,
        'asr.privacy.newsletter_pending_days' => 8,
        'asr.privacy.newsletter_confirmation_hours' => 49,
        'asr.privacy.conversion_retention_days' => 396,
        'asr.tracking.visitor_cookie_days' => 181,
        'asr.tracking.variant_cookie_days' => 29,
        'asr.tracking.consent_cookie_days' => 179,
    ]);

    $this->get('/fr/privacy')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('legal/Privacy', false)
            ->where('privacy.retention', [
                'contact_days' => 400,
                'contact_trash_days' => 31,
                'newsletter_pending_days' => 8,
                'newsletter_confirmation_hours' => 49,
                'conversion_days' => 396,
                'visitor_cookie_days' => 181,
                'variant_cookie_days' => 29,
                'consent_cookie_days' => 179,
            ])
            ->where('privacy.updated_at', config('asr.privacy.policy_updated_at'))
            ->where('seo.canonical', url('/fr/privacy'))
            ->where('privacy.anpdp_reference', null)
            ->has('privacy.controller.name'));
});

it('renders every retention value and the Law 18-07 section from props', function (): void {
    $source = legalSource('Privacy.vue');

    foreach (['contact_days', 'contact_trash_days', 'newsletter_pending_days', 'newsletter_confirmation_hours', 'conversion_days',
        'visitor_cookie_days', 'variant_cookie_days'] as $key) {
        expect($source)->toContain("retention.{$key}");
    }

    expect($source)->toContain('id="law-18-07"')
        ->and($source)->toContain('v-if="privacy.anpdp_reference"')
        ->and($source)->toContain('privacy.controller.name')
        ->and($source)->toContain('<SeoHead');

    foreach (['ar', 'fr', 'en'] as $locale) {
        $messages = json_decode((string) file_get_contents(resource_path("js/i18n/locales/{$locale}/legal.json")), true);

        foreach (['contact_messages_retention', 'newsletter_confirmation', 'analytics_consented', 'analytics_retention'] as $key) {
            expect($messages['privacy'][$key])->toMatch('/\{[a-z_]+\}/');
            expect($messages['privacy'][$key])->not->toMatch('/\b(365|395|180|30|48|7)\b/');
        }
    }
});

it('shows the ANPDP reference once it is filled', function (): void {
    $settings = app(CompanyProfileSettings::class);
    $settings->privacy_anpdp_reference = 'ANPDP-2026-0042';
    $settings->save();

    $this->get('/en/privacy')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('privacy.anpdp_reference', 'ANPDP-2026-0042'));
});

it('lists every client-side store on the cookies page', function (): void {
    $this->get('/cookies')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('legal/Cookies', false)
            ->where('sessionCookie', config('session.cookie'))
            ->where('sessionLifetimeMinutes', (int) config('session.lifetime'))
            ->where('seo.title', __('seo.legal.cookies.title', [], 'ar'))
            ->has('privacy.retention.consent_cookie_days'));

    $source = legalSource('Cookies.vue');

    foreach (['props.sessionCookie', "'XSRF-TOKEN'", 'THEME_STORAGE_KEY', "'asr_consent'", "'asr_vid'", "'asr_hv'"] as $store) {
        expect($source)->toContain($store);
    }

    // Every localStorage key of the frontend is listed (the theme key is imported, the others written literally).
    preg_match_all("/const\s+\w*STORAGE_KEY\s*=\s*'([^']+)'/", (string) file_get_contents(resource_path('js/layouts/PublicLayout.vue')), $layoutKeys);

    foreach ($layoutKeys[1] as $key) {
        expect($source)->toContain("'{$key}'");
    }
});

it('lists every localStorage key the theme composable writes on the cookies page', function (): void {
    $source = legalSource('Cookies.vue');
    $composable = (string) file_get_contents(resource_path('js/composables/useTheme.ts'));

    preg_match_all('/window\.localStorage\.setItem\((\w+)\s*,/', $composable, $writtenConstants);
    expect($writtenConstants[1])->not->toBeEmpty();

    foreach (array_unique($writtenConstants[1]) as $constant) {
        preg_match("/const\s+{$constant}\s*=\s*'([^']+)'/", $composable, $declaration);
        expect($declaration)->toHaveKey(1);

        $imported = preg_match("/import\s*\{[^}]*\b{$constant}\b[^}]*\}\s*from\s*'@\/composables\/useTheme'/", $source) === 1;
        $mirrored = preg_match("/const\s+{$constant}\s*=\s*'".preg_quote($declaration[1], '/')."'/", $source) === 1;

        expect($imported || $mirrored)->toBeTrue("Cookies.vue does not declare the theme key '{$declaration[1]}'")
            ->and($source)->toMatch("/name:[^\\n]*\\b{$constant}\\b/");
    }
});

it('gives the terms page its head metadata', function (): void {
    $this->get('/en/terms')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('legal/Terms', false)
            ->where('seo.title', __('seo.legal.terms.title', [], 'en')));

    expect(legalSource('Terms.vue'))->toContain('<SeoHead :seo="seo" />');
});
