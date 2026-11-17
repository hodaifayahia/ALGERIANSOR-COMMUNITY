<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\LegalPageKey;
use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Settings\GeneralSettings;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\Seo\SeoBuilder;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The legal pages `/privacy`, `/terms` and `/cookies` in the three locales (contract §4.5, §10.8): the Phase 1 props,
 * the page's SEO metadata and the `privacy` block (retention values from config, the ANPDP reference, the data
 * controller), so the notices never type a retention period or an unverified fact.
 */
class LegalPageController extends Controller
{
    public function __construct(protected SeoBuilder $seo) {}

    public function privacy(): Response
    {
        return Inertia::render('legal/Privacy', [
            'consentVersion' => (string) config('asr.privacy.consent_version'),
            'purgeAfterDays' => (int) config('asr.privacy.account_purge_after_days'),
            'contactEmail' => GeneralSettings::valueOrDefault('contact_email'),
            'partnerRejectedRetentionDays' => (int) config('asr.partners.rejected_retention_days'),
            'partnerPendingRetentionDays' => (int) config('asr.partners.pending_retention_days'),
            'partnerApprovedContactRetentionDays' => (int) config('asr.partners.approved_contact_retention_days'),
            ...$this->shared(LegalPageKey::Privacy),
        ]);
    }

    public function terms(): Response
    {
        return Inertia::render('legal/Terms', [
            'consentVersion' => (string) config('asr.privacy.consent_version'),
            'contactEmail' => GeneralSettings::valueOrDefault('contact_email'),
            ...$this->shared(LegalPageKey::Terms),
        ]);
    }

    public function cookies(): Response
    {
        return Inertia::render('legal/Cookies', [
            'contactEmail' => GeneralSettings::valueOrDefault('contact_email'),
            'sessionCookie' => (string) config('session.cookie'),
            'sessionLifetimeMinutes' => (int) config('session.lifetime'),
            ...$this->shared(LegalPageKey::Cookies),
        ]);
    }

    /**
     * @return array{seo: array<string, mixed>, privacy: array<string, mixed>}
     */
    protected function shared(LegalPageKey $key): array
    {
        $locale = Locale::tryFrom(app()->getLocale()) ?? Locale::default();

        return [
            'seo' => $this->seo->forLegal($key, $locale)->toArray(),
            'privacy' => $this->privacyProps($locale),
        ];
    }

    /**
     * @return array{updated_at: string, retention: array<string, int>, anpdp_reference: string|null, controller: array{name: string, email: string|null, address: string|null}}
     */
    protected function privacyProps(Locale $locale): array
    {
        $contact = CompanyProfile::contact($locale->value);

        return [
            'updated_at' => (string) config('asr.privacy.policy_updated_at', ''),
            'retention' => [
                'contact_days' => (int) config('asr.privacy.contact_retention_days', 365),
                'contact_trash_days' => (int) config('asr.privacy.contact_trash_days', 30),
                'newsletter_pending_days' => (int) config('asr.privacy.newsletter_pending_days', 7),
                'newsletter_confirmation_hours' => (int) config('asr.privacy.newsletter_confirmation_hours', 48),
                'conversion_days' => (int) config('asr.privacy.conversion_retention_days', 395),
                'visitor_cookie_days' => (int) config('asr.tracking.visitor_cookie_days', 180),
                'variant_cookie_days' => (int) config('asr.tracking.variant_cookie_days', 30),
                'consent_cookie_days' => (int) config('asr.tracking.consent_cookie_days', 180),
            ],
            'anpdp_reference' => CompanyProfile::text('privacy_anpdp_reference', $locale->value),
            'controller' => [
                'name' => CompanyProfile::university($locale->value)['name'],
                'email' => $contact['email'],
                'address' => $contact['address'],
            ],
        ];
    }
}
