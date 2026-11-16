<?php

use Inertia\Testing\AssertableInertia;
use Tests\Feature\I18n\Support\TranslationCatalog;

/*
 * The privacy notice gains the "Partner applications" and "Institutions" sections (D22), with the retention periods of
 * config/asr.php.
 */

it('gives the privacy page the configured partner retention periods', function (): void {
    config([
        'asr.partners.rejected_retention_days' => 90,
        'asr.partners.pending_retention_days' => 200,
        'asr.partners.approved_contact_retention_days' => 120,
    ]);

    $this->get(route('privacy'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('legal/Privacy')
            ->where('partnerRejectedRetentionDays', 90)
            ->where('partnerPendingRetentionDays', 200)
            ->where('partnerApprovedContactRetentionDays', 120)
            ->where('purgeAfterDays', (int) config('asr.privacy.account_purge_after_days')));
});

it('renders both new sections with the retention periods', function (): void {
    $source = (string) file_get_contents(resource_path('js/pages/legal/Privacy.vue'));

    expect($source)
        ->toContain('id="privacy-institutions"')
        ->toContain("t('legal.privacy.institutions_heading')")
        ->toContain("t('legal.privacy.institutions_text')")
        ->toContain('id="privacy-partners"')
        ->toContain("t('legal.privacy.partners_heading')")
        ->toContain("t('legal.privacy.partners_data')")
        ->toContain("t('legal.privacy.partners_purpose')")
        ->toMatch("/t\\('legal\\.privacy\\.partners_retention_pending', \\{ days: partnerPendingRetentionDays \\}\\)/")
        ->toMatch("/t\\('legal\\.privacy\\.partners_retention_rejected', \\{ days: partnerRejectedRetentionDays \\}\\)/")
        ->toMatch("/t\\('legal\\.privacy\\.partners_retention_approved', \\{\\s*days: partnerApprovedContactRetentionDays,\\s*\\}\\)/")
        ->toMatch("/t\\('legal\\.privacy\\.partners_withdraw', \\{ days: purgeAfterDays \\}\\)/");
});

it('words the new sections in every locale with the number of days as a placeholder', function (string $locale): void {
    $privacy = TranslationCatalog::load("resources/js/i18n/locales/{$locale}/legal.json")['privacy'];

    foreach (['institutions_heading', 'institutions_text', 'partners_heading', 'partners_data', 'partners_purpose'] as $key) {
        expect($privacy[$key] ?? null)->toBeString()->not->toBeEmpty();
    }

    foreach (['partners_retention_pending', 'partners_retention_rejected', 'partners_retention_approved', 'partners_withdraw'] as $key) {
        expect($privacy[$key] ?? null)->toBeString()->toContain('{days}');
    }
})->with(['ar', 'fr', 'en']);
