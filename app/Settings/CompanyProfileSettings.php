<?php

namespace App\Settings;

use App\Support\PublicSite\CompanyProfileManifest;

/**
 * Company profile of the public site (group `company_profile`, Phase 3 contract §2.6): the programme, ALGERIANSOR
 * COMMUNITY facts, contact extras and press texts. Every fact is an editable CMS field
 * seeded from the owner-approved manifest with `[TO FILL: …]` placeholders (owner decision 0.3.7, rule P3-E): never
 * type a company fact in code.
 *
 * Translatable values are `{ar, fr, en}` arrays. The university's name, website and logo are NOT stored here: they live
 * on the Phase 2 primary institution (CompanyProfile::university()). The ASR agreement lives in the agreements registry (its
 * primary agreement, read only through AgreementSource; ADR P3-O, P8-D/P8-E).
 */
class CompanyProfileSettings extends AsrSettings
{
    /** @var array<string, string> */
    public array $programme_name;

    public string $programme_short_name;

    /** @var array<string, string> */
    public array $programme_description_short;

    /** @var array<string, string> */
    public array $programme_description_medium;

    /** @var array<string, string> */
    public array $programme_description_long;

    /** @phpstan-var list<array<string, mixed>> */
    public array $programme_concept;

    /** A faculty of the primary institution (the faculty leading the programme). */
    public ?int $university_lead_faculty_id;

    /** @var array<string, string> */
    public array $company_name;

    public ?string $company_name_ar;

    /** @var array<string, string> */
    public array $company_legal_form;

    public ?string $company_registration_number;

    public ?int $company_founding_year;

    /** @var array<string, string> */
    public array $company_headquarters;

    /** @var array<string, string> */
    public array $company_tagline;

    /** @var array<string, string> */
    public array $company_summary;

    /** @var array<string, string> */
    public array $company_mission;

    /** @var array<string, string> */
    public array $company_vision;

    /** @phpstan-var list<array<string, mixed>> */
    public array $company_values;

    /** @var array<string, string> */
    public array $company_founding_story;

    /**
     * Limited Markdown, rendered only through SafeMarkdown.
     *
     * @var array<string, string>
     */
    public array $company_full_story;

    /** @phpstan-var list<array<string, mixed>> */
    public array $company_timeline;

    /** @phpstan-var list<array<string, mixed>> */
    public array $company_awards;

    public ?string $company_website;

    public ?float $contact_map_latitude;

    public ?float $contact_map_longitude;

    /** @var array<string, string> */
    public array $contact_office_hours;

    /** @var array<string, string> */
    public array $contact_response_time_note;

    public ?string $contact_press_email;

    /** YouTube URL (rendered only through the click-to-load video facade). */
    public ?string $featured_video_url;

    /** YouTube URL (rendered only through the click-to-load video facade). */
    public ?string $explainer_video_url;

    /** @var array<string, string> */
    public array $press_boilerplate_short;

    /** @var array<string, string> */
    public array $press_boilerplate_long;

    /** @phpstan-var list<array<string, mixed>> */
    public array $brand_colors;

    /** ANPDP declaration/authorisation reference under Law 18-07 (shown on /privacy#law-18-07 once filled). */
    public ?string $privacy_anpdp_reference;

    public static function group(): string
    {
        return 'company_profile';
    }

    /**
     * The manifest defaults (rule P3-E), shared with the settings migration, without the `agreement_*` keys (moved to
     * the agreements registry, ADR P8-E).
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return array_filter(
            CompanyProfileManifest::defaults(),
            fn (string $property): bool => ! str_starts_with($property, 'agreement_'),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
