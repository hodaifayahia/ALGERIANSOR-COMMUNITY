<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\Locale;
use App\Enums\PublicMetric;
use App\Enums\PublicPageKey;
use App\Http\Controllers\Controller;
use App\Settings\CompanyProfileSettings;
use App\Support\Brand\BrandAssets;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Agreements\AgreementSource;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\ContentVersion;
use App\Support\PublicSite\LocalizedUrl;
use App\Support\PublicSite\Sections\Presenters\StoryTimelinePresenter;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Seo\SeoBuilder;
use App\Support\PublicSite\Stats\PublicStats;
use App\Support\PublicSite\Stats\StatsSnapshot;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

/**
 * `GET /media-kit/fact-sheet` (`media-kit.fact-sheet`, localized; contract §4.1, ADR P3-J): the printable fact sheet
 * of the media kit ("Print / save as PDF"), generated from the company profile and the live figures. Company facts
 * pass the placeholder rule (never published unfilled); figures below `asr.public_site.min_public_metric` are left
 * out. Computed unrestricted (rule R1) and cached per locale and content version like the public pages; noindex.
 */
class FactSheetController extends Controller
{
    /**
     * Metrics printed on the fact sheet, in order.
     *
     * @var list<PublicMetric>
     */
    public const array METRICS = [
        PublicMetric::Members,
        PublicMetric::Students,
        PublicMetric::Teachers,
        PublicMetric::VerifiedHours,
        PublicMetric::InitiativesCompleted,
        PublicMetric::Beneficiaries,
        PublicMetric::Partners,
        PublicMetric::AppDownloads,
    ];

    public function __invoke(SeoBuilder $seo, PublicStats $stats, AgreementSource $agreements): Response
    {
        $locale = Locale::tryFrom(app()->getLocale()) ?? Locale::default();

        $sheet = Cache::remember(
            'asr.fact_sheet.'.ContentVersion::current().'.'.$locale->value,
            (int) config('asr.public_site.page_cache_seconds', 300),
            fn (): array => CurrentInstitution::instance()->runUnrestricted(fn (): array => self::sheet($locale, $stats->snapshot(), $agreements)),
        );

        return Inertia::render('public/FactSheet', [
            'seo' => $seo->forUtility((string) __('website.utility.fact_sheet'), 'media-kit.fact-sheet', $locale)->toArray(),
            'sheet' => $sheet,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function sheet(Locale $locale, StatsSnapshot $snapshot, AgreementSource $agreements): array
    {
        $context = new SectionContext(PublicPageKey::MediaKit, $locale);
        $setting = static fn (string $property): mixed => CompanyProfileSettings::valueOrDefault($property);

        $programme = [
            'name' => $context->text($setting('programme_name')),
            'short_name' => $context->text($setting('programme_short_name')),
        ];
        StoryTimelinePresenter::put($programme, 'description', $context->localized($setting('programme_description_medium')) ?? $context->localized($setting('programme_description_short')));

        $company = [
            'name' => $context->text($setting('company_name')),
            'name_ar' => $context->text($setting('company_name_ar')),
            'legal_form' => $context->text($setting('company_legal_form')),
            'founding_year' => StoryTimelinePresenter::year($setting('company_founding_year')),
            'headquarters' => $context->text($setting('company_headquarters')),
            'website' => StoryTimelinePresenter::externalUrl($context, $setting('company_website')),
        ];
        StoryTimelinePresenter::put($company, 'summary', $context->localized($setting('press_boilerplate_short')) ?? $context->localized($setting('company_summary')));

        $agreement = $agreements->current($locale->value);
        $minimum = (int) config('asr.public_site.min_public_metric', 1);
        $metrics = [];
        $usesShowcase = false;

        foreach (self::METRICS as $metric) {
            $value = $snapshot->metric($metric);

            if ($value === null || $value < $minimum) {
                continue;
            }

            $usesShowcase = $usesShowcase || $snapshot->metricSource($metric) === StatsSnapshot::SHOWCASE;
            $metrics[] = [
                'key' => $metric->value,
                'label' => (string) __('enums.public_metric.'.$metric->value, [], $locale->value),
                'value' => $value,
            ];
        }

        $contact = CompanyProfile::contact($locale->value);

        return [
            'brand' => [
                'name' => BrandAssets::fullName(),
                'logo' => BrandAssets::customLogoUrl() ?? asset(BrandAssets::LOGO_PNG),
            ],
            'programme' => $programme,
            'company' => $company,
            'university' => CompanyProfile::university($locale->value),
            'lead_faculty' => CompanyProfile::leadFaculty($locale->value),
            'agreement' => $agreement === null ? null : [
                'title' => $agreement->title,
                'status' => $agreement->status->value,
                'status_label' => (string) $agreement->status->getLabel(),
                'signed_at' => $agreement->status->requiresSigningDetails() ? $agreement->signedAt?->toDateString() : null,
            ],
            'metrics' => $metrics,
            'showcase' => $usesShowcase,
            'contact' => [
                'email' => $contact['email'],
                'press_email' => $contact['press_email'],
                'phone' => $contact['phone'],
                'address' => $contact['address'],
            ],
            'urls' => [
                'home' => LocalizedUrl::page(PublicPageKey::Home, $locale),
                'media_kit' => LocalizedUrl::page(PublicPageKey::MediaKit, $locale),
            ],
            'generated_at' => $snapshot->generatedAt()->toIso8601String(),
        ];
    }
}
