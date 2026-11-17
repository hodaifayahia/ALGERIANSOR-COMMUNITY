<?php

namespace App\Support\PublicSite;

use Illuminate\Support\Arr;
use RuntimeException;

/**
 * Reader of the owner-approved company-profile manifest (database/data/landing/company-profile.json, a byte-identical
 * copy of the validated content file; contract §2.4, §2.6, owner decision 0.3.7).
 *
 * The manifest is the single source of the CompanyProfileSettings defaults (rule P3-E: translatable text keeps the
 * manifest's `[TO FILL: …]` values verbatim, non-translatable free text keeps the manifest string, typed fields are
 * null, repeaters keep the manifest items) and of the content-to-fill documentation and check.
 *
 * Stateless: every method reads the file (call statically or through the container).
 */
final class CompanyProfileManifest
{
    public const string FILE = 'data/landing/company-profile.json';

    /**
     * Manifest path => CompanyProfileSettings property, or an external target (`general.*` for GeneralSettings,
     * `institution.primary.*` for the Phase 2 primary institution). Agreement paths map to the `agreement_*`
     * properties, which only AgreementSource reads (P3-O).
     *
     * @var array<string, string>
     */
    public const array PROPERTY_MAP = [
        'programme.name' => 'programme_name',
        'programme.short_name' => 'programme_short_name',
        'programme.tagline' => 'general.tagline',
        'programme.description_short' => 'programme_description_short',
        'programme.description_medium' => 'programme_description_medium',
        'programme.description_long' => 'programme_description_long',
        'programme.concept_simple' => 'programme_concept',
        'university.name' => 'institution.primary.name',
        'university.lead_faculty' => 'university_lead_faculty_id',
        'university.logo' => 'institution.primary.logo',
        'university.website' => 'institution.primary.website',
        'company.name' => 'company_name',
        'company.name_ar' => 'company_name_ar',
        'company.legal_form' => 'company_legal_form',
        'company.registration_number' => 'company_registration_number',
        'company.founding_year' => 'company_founding_year',
        'company.headquarters' => 'company_headquarters',
        'company.tagline' => 'company_tagline',
        'company.summary' => 'company_summary',
        'company.mission' => 'company_mission',
        'company.vision' => 'company_vision',
        'company.values' => 'company_values',
        'company.founding_story' => 'company_founding_story',
        'company.full_story' => 'company_full_story',
        'company.timeline' => 'company_timeline',
        'company.awards' => 'company_awards',
        'company.website' => 'company_website',
        'agreement.title' => 'agreement_title',
        'agreement.status' => 'agreement_status',
        'agreement.type' => 'agreement_type',
        'agreement.parties' => 'agreement_parties',
        'agreement.commitments' => 'agreement_commitments',
        'agreement.objectives' => 'agreement_objectives',
        'agreement.reference_number' => 'agreement_reference',
        'agreement.signed_at' => 'agreement_signed_at',
        'agreement.start_date' => 'agreement_start_date',
        'agreement.end_date' => 'agreement_end_date',
        'agreement.signatories' => 'agreement_signatories',
        'agreement.responsible_persons' => 'agreement_responsible_persons',
        'contact.email' => 'general.contact_email',
        'contact.phone' => 'general.contact_phone',
        'contact.address' => 'general.address',
        'contact.map_coordinates' => 'contact_map_latitude',
        'contact.office_hours' => 'contact_office_hours',
        'contact.response_time_note' => 'contact_response_time_note',
        'contact.press_email' => 'contact_press_email',
        'social_links.email' => 'general.social_links.email',
        'social_links.youtube' => 'general.social_links.youtube',
        'social_links.facebook' => 'general.social_links.facebook',
        'social_links.x' => 'general.social_links.x',
        'social_links.instagram' => 'general.social_links.instagram',
        'social_links.tiktok' => 'general.social_links.tiktok',
        'social_links.featured_youtube_video' => 'featured_video_url',
        'social_links.explainer_video' => 'explainer_video_url',
        'press_kit.company_boilerplate_short' => 'press_boilerplate_short',
        'press_kit.company_boilerplate_long' => 'press_boilerplate_long',
        'press_kit.brand_colors' => 'brand_colors',
        'privacy.anpdp_reference' => 'privacy_anpdp_reference',
    ];

    /**
     * Manifest fields stored outside the settings (no property): their store.
     *
     * @var array<string, string>
     */
    public const array OTHER_TARGETS = [
        'team.company_members' => 'team_members.community',
        'team.university_coordinators' => 'team_members.university',
        'press_kit.team_photos' => 'section.press_photos',
        'media_mentions' => 'media_mentions',
    ];

    /**
     * Manifest fields with no store before a later phase: where they will be edited (contract §2.6). They have no
     * target, so `asr:content-check` never evaluates them.
     *
     * @var array<string, string>
     */
    private const array DEFERRED_LOCATIONS = [
        'agreement.document' => 'Phase 9 (agreements registry)',
    ];

    /**
     * Labels of manifest nodes that carry none (the name of the admin resource that holds them).
     *
     * @var array<string, array<string, string>>
     */
    private const array LABELS = [
        'media_mentions' => ['ar' => 'الظهور الإعلامي', 'fr' => 'Mentions dans les médias', 'en' => 'Media mentions'],
    ];

    /**
     * Properties stored together with the mapped one (the coordinates field holds latitude and longitude).
     *
     * @var array<string, list<string>>
     */
    public const array COMPANION_PROPERTIES = [
        'contact_map_latitude' => ['contact_map_longitude'],
    ];

    /**
     * Property or external target => section type values (plus `footer` and `legal_privacy`) that show it; used by
     * `asr:content-check` to decide whether a placeholder is published.
     *
     * @var array<string, list<string>>
     */
    public const array USAGE = [
        'programme_name' => ['footer', 'fact_sheet'],
        'programme_short_name' => ['fact_sheet'],
        'programme_description_short' => ['official_descriptions', 'fact_sheet'],
        'programme_description_medium' => ['official_descriptions', 'fact_sheet'],
        'programme_description_long' => ['official_descriptions', 'fact_sheet'],
        'programme_concept' => ['asr_concept'],
        'university_lead_faculty_id' => ['partnership'],
        'company_name' => ['footer', 'who_we_are', 'partnership', 'story_timeline', 'official_descriptions', 'fact_sheet'],
        'company_name_ar' => ['footer', 'story_timeline', 'official_descriptions'],
        'company_legal_form' => ['footer', 'story_timeline', 'official_descriptions'],
        'company_registration_number' => ['footer', 'story_timeline'],
        'company_founding_year' => ['who_we_are', 'story_timeline', 'official_descriptions'],
        'company_headquarters' => ['story_timeline', 'official_descriptions'],
        'company_tagline' => ['who_we_are', 'story_timeline'],
        'company_summary' => ['who_we_are', 'story_timeline', 'official_descriptions', 'fact_sheet'],
        'company_mission' => ['who_we_are', 'mission_vision_values'],
        'company_vision' => ['who_we_are', 'mission_vision_values'],
        'company_values' => ['who_we_are', 'mission_vision_values'],
        'company_founding_story' => ['who_we_are', 'story_timeline'],
        'company_full_story' => ['story_timeline'],
        'company_timeline' => ['story_timeline'],
        'company_awards' => ['story_timeline', 'official_descriptions'],
        'company_website' => ['footer', 'story_timeline', 'official_descriptions'],
        'agreement_title' => ['agreement'],
        'agreement_status' => ['partnership', 'agreement'],
        'agreement_type' => ['agreement'],
        'agreement_parties' => ['agreement'],
        'agreement_commitments' => ['agreement'],
        'agreement_objectives' => ['agreement'],
        'agreement_reference' => ['agreement'],
        'agreement_signed_at' => ['partnership', 'agreement'],
        'agreement_start_date' => ['partnership', 'agreement'],
        'agreement_end_date' => ['agreement'],
        'agreement_signatories' => ['agreement'],
        'agreement_responsible_persons' => [],
        'contact_map_latitude' => ['contact_details', 'footer'],
        'contact_map_longitude' => ['contact_details', 'footer'],
        'contact_office_hours' => ['contact_details'],
        'contact_response_time_note' => ['contact_details'],
        'contact_press_email' => ['contact_details', 'official_descriptions'],
        'featured_video_url' => ['news_social'],
        'explainer_video_url' => ['how_it_works'],
        'press_boilerplate_short' => ['official_descriptions', 'fact_sheet'],
        'press_boilerplate_long' => ['official_descriptions'],
        'brand_colors' => ['brand_colors'],
        'privacy_anpdp_reference' => ['legal_privacy'],
        'general.tagline' => ['footer'],
        'general.contact_email' => ['footer', 'contact_details', 'fact_sheet'],
        'general.contact_phone' => ['footer', 'contact_details'],
        'general.address' => ['footer', 'contact_details'],
        'general.social_links.email' => ['footer', 'news_social', 'contact_details'],
        'general.social_links.youtube' => ['footer', 'news_social', 'contact_details'],
        'general.social_links.facebook' => ['footer', 'news_social', 'contact_details'],
        'general.social_links.x' => ['footer', 'news_social', 'contact_details'],
        'general.social_links.instagram' => ['footer', 'news_social', 'contact_details'],
        'general.social_links.tiktok' => ['footer', 'news_social', 'contact_details'],
        'institution.primary.name' => ['hero', 'partnership', 'footer', 'story_timeline', 'brand_assets'],
        'institution.primary.website' => ['footer', 'partnership'],
        'institution.primary.logo' => ['hero', 'partnership', 'footer', 'brand_assets'],
        'team_members.community' => ['team'],
        'team_members.university' => ['team'],
        'section.press_photos' => ['press_photos'],
        'media_mentions' => ['media_mentions'],
    ];

    /**
     * Fields the platform needs that the manifest does not list (same shape as a ManifestField).
     *
     * @var array<string, array{property: string, status: string, required: bool, type: string, translatable: bool, label: array<string, string>, placeholder: string}>
     */
    public const array ADDITIONAL_FIELDS = [
        'privacy.anpdp_reference' => [
            'property' => 'privacy_anpdp_reference',
            'status' => 'to_fill',
            'required' => false,
            'type' => 'text',
            'translatable' => false,
            'label' => [
                'ar' => 'مرجع التصريح أو الترخيص لدى السلطة الوطنية لحماية المعطيات ذات الطابع الشخصي',
                'fr' => 'Référence de la déclaration ou de l’autorisation auprès de l’ANPDP',
                'en' => 'ANPDP declaration or authorisation reference',
            ],
            'placeholder' => '[TO FILL: ANPDP declaration/authorisation reference under Law 18-07]',
        ],
    ];

    /**
     * Settings properties seeded null whatever the manifest holds (typed fields, rule P3-E).
     *
     * @var list<string>
     */
    private const array TYPED_PROPERTIES = [
        'university_lead_faculty_id', 'company_founding_year', 'company_website', 'agreement_type', 'agreement_signed_at',
        'agreement_start_date', 'agreement_end_date', 'contact_map_latitude', 'contact_map_longitude',
        'contact_press_email', 'featured_video_url', 'explainer_video_url', 'privacy_anpdp_reference',
    ];

    /**
     * The decoded manifest.
     *
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        $path = database_path(self::FILE);

        if (! is_file($path)) {
            throw new RuntimeException("The company-profile manifest [{$path}] is missing.");
        }

        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        return is_array($data) ? $data : [];
    }

    /**
     * Every field of the manifest (nodes with a `status`) followed by ADDITIONAL_FIELDS, in manifest order.
     *
     * @return list<ManifestField>
     */
    public static function fields(): array
    {
        $fields = [];

        foreach (self::data() as $section => $node) {
            if (str_starts_with((string) $section, '_') || ! is_array($node)) {
                continue;
            }

            // A section that is itself a field has a string status (`agreement.status` is a child field, not one).
            if (is_string($node['status'] ?? null)) {
                $fields[] = self::field((string) $section, $node);

                continue;
            }

            foreach ($node as $key => $child) {
                if (! str_starts_with((string) $key, '_') && is_array($child) && is_string($child['status'] ?? null)) {
                    $fields[] = self::field("{$section}.{$key}", $child);
                }
            }
        }

        foreach (self::ADDITIONAL_FIELDS as $path => $definition) {
            $fields[] = new ManifestField(
                path: $path,
                property: $definition['property'],
                mapsTo: null,
                status: $definition['status'],
                required: $definition['required'],
                type: $definition['type'],
                translatable: $definition['translatable'],
                label: $definition['label'],
                placeholder: $definition['placeholder'],
                usage: self::usage($definition['property']),
                adminLocation: self::adminLocation($definition['property']),
            );
        }

        return $fields;
    }

    /**
     * Section types (plus `footer`, `legal_privacy`) that show a property or target.
     *
     * @return list<string>
     */
    public static function usage(?string $target): array
    {
        return $target === null ? [] : (self::USAGE[$target] ?? []);
    }

    /**
     * The field of a manifest path (or of ADDITIONAL_FIELDS), or null. `$node` is the manifest node when known.
     *
     * @param  array<string, mixed>|null  $node
     */
    public static function field(string $path, ?array $node = null): ?ManifestField
    {
        if ($node === null) {
            foreach (self::fields() as $field) {
                if ($field->path === $path) {
                    return $field;
                }
            }

            return null;
        }

        $target = self::PROPERTY_MAP[$path] ?? null;
        $external = $target !== null && self::isExternalTarget($target);
        $property = $target !== null && ! $external ? $target : null;
        $mapsTo = $external ? $target : (self::OTHER_TARGETS[$path] ?? (is_string($node['maps_to'] ?? null) ? $node['maps_to'] : null));
        $value = $node['value'] ?? ($node['items'] ?? null);

        return new ManifestField(
            path: $path,
            property: $property,
            mapsTo: $mapsTo,
            status: is_string($node['status'] ?? null) ? $node['status'] : 'known',
            required: self::required($node['required_for_production'] ?? false),
            type: self::type($node, $value),
            translatable: (bool) ($node['translatable'] ?? LocalizedValue::isTranslations($value)),
            label: self::label($node, $path),
            placeholder: self::placeholder($node, $value),
            usage: self::usage($target ?? $mapsTo),
            adminLocation: self::DEFERRED_LOCATIONS[$path] ?? self::adminLocation($target ?? $mapsTo),
            value: $value,
        );
    }

    /**
     * Defaults of every CompanyProfileSettings property (rule P3-E), shared by the settings migration and
     * CompanyProfileSettings::defaults(). `university_lead_faculty_id` is null here: the settings migration looks up
     * the faculty whose code is leadFacultyCode() (unscoped, primary institution).
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        $data = self::data();
        $value = fn (string $path): mixed => Arr::get($data, $path.'.value');
        $items = fn (string $path): array => array_values(array_filter((array) Arr::get($data, $path.'.items', []), is_array(...)));

        $defaults = [
            'programme_name' => $value('programme.name'),
            'programme_short_name' => $value('programme.short_name'),
            'programme_description_short' => $value('programme.description_short'),
            'programme_description_medium' => $value('programme.description_medium'),
            'programme_description_long' => $value('programme.description_long'),
            'programme_concept' => array_map(
                fn (array $item): array => ['title' => $item['title'] ?? null, 'text' => $item['text'] ?? null],
                array_values(array_filter((array) $value('programme.concept_simple'), is_array(...))),
            ),
            'university_lead_faculty_id' => null,
            'company_name' => $value('company.name'),
            'company_name_ar' => self::stringOrNull($value('company.name_ar')),
            'company_legal_form' => $value('company.legal_form'),
            'company_registration_number' => self::stringOrNull($value('company.registration_number')),
            'company_founding_year' => null,
            'company_headquarters' => $value('company.headquarters'),
            'company_tagline' => $value('company.tagline'),
            'company_summary' => $value('company.summary'),
            'company_mission' => $value('company.mission'),
            'company_vision' => $value('company.vision'),
            'company_values' => array_map(fn (array $item): array => [
                'icon' => IconCatalog::normalize(is_string($item['icon'] ?? null) ? $item['icon'] : null),
                'title' => $item['title'] ?? null,
                'description' => $item['description'] ?? null,
            ], $items('company.values')),
            'company_founding_story' => $value('company.founding_story'),
            'company_full_story' => $value('company.full_story'),
            'company_timeline' => array_map(fn (array $item): array => [
                'date' => self::stringOrNull($item['date'] ?? null),
                'title' => $item['title'] ?? null,
                'description' => $item['description'] ?? null,
            ], $items('company.timeline')),
            'company_awards' => array_map(fn (array $item): array => [
                'year' => is_int($item['year'] ?? null) ? $item['year'] : null,
                'title' => $item['title'] ?? null,
                'issuer' => $item['issuer'] ?? ($item['awarded_by'] ?? null),
                'url' => null,
            ], $items('company.awards')),
            'company_website' => null,
            'agreement_title' => $value('agreement.title'),
            'agreement_status' => self::stringOrNull($value('agreement.status')) ?? 'proposed',
            'agreement_type' => null,
            'agreement_parties' => array_map(fn (array $item): array => [
                'name' => $item['name'] ?? null,
                'represented_by' => $item['represented_by'] ?? null,
            ], array_values(array_filter((array) $value('agreement.parties'), is_array(...)))),
            'agreement_commitments' => array_map(fn (array $item): array => [
                'party' => self::stringOrNull($item['party'] ?? null),
                'text' => $item['text'] ?? null,
                'progress' => is_int($item['progress'] ?? null) ? $item['progress'] : 0,
            ], array_values(array_filter((array) $value('agreement.commitments'), is_array(...)))),
            'agreement_objectives' => $value('agreement.objectives'),
            'agreement_reference' => self::stringOrNull($value('agreement.reference_number')),
            'agreement_signed_at' => null,
            'agreement_start_date' => null,
            'agreement_end_date' => null,
            'agreement_signatories' => array_map(fn (array $item): array => [
                'party' => self::stringOrNull($item['party'] ?? null),
                'name' => self::stringOrNull($item['name'] ?? null),
                'title' => $item['title'] ?? null,
            ], $items('agreement.signatories')),
            'agreement_responsible_persons' => self::stringOrNull($value('agreement.responsible_persons')),
            'contact_map_latitude' => null,
            'contact_map_longitude' => null,
            'contact_office_hours' => $value('contact.office_hours'),
            'contact_response_time_note' => $value('contact.response_time_note'),
            'contact_press_email' => null,
            'featured_video_url' => null,
            'explainer_video_url' => null,
            'press_boilerplate_short' => $value('press_kit.company_boilerplate_short'),
            'press_boilerplate_long' => $value('press_kit.company_boilerplate_long'),
            'brand_colors' => array_map(fn (array $item): array => [
                'token' => $item['token'] ?? null,
                'hex' => $item['hex'] ?? null,
                'name' => $item['name'] ?? null,
            ], array_values(array_filter((array) $value('press_kit.brand_colors'), is_array(...)))),
            'privacy_anpdp_reference' => null,
        ];

        foreach (self::TYPED_PROPERTIES as $property) {
            $defaults[$property] = null;
        }

        return $defaults;
    }

    /**
     * Code of the lead faculty named by the manifest (`FSECG`), used by the settings migration.
     */
    public static function leadFacultyCode(): ?string
    {
        $code = Arr::get(self::data(), 'university.lead_faculty.value.code');

        return is_string($code) && $code !== '' ? $code : null;
    }

    public static function isExternalTarget(string $target): bool
    {
        return str_starts_with($target, 'general.') || str_starts_with($target, 'institution.');
    }

    /**
     * Where an administrator edits a property or target (English, for docs and command output).
     */
    public static function adminLocation(?string $target): string
    {
        if ($target === null) {
            return '—';
        }

        return match (true) {
            str_starts_with($target, 'general.') => 'Settings → General settings',
            str_starts_with($target, 'institution.primary.') => 'Members → Institutions → Université de Ghardaïa',
            str_starts_with($target, 'team_members.') => 'Website → Team',
            $target === 'media_mentions' => 'Website → Media mentions',
            $target === 'section.press_photos' => 'Website → Public pages → Media kit → Press photos',
            str_starts_with($target, 'programme_') => 'Website → Company profile → Programme',
            str_starts_with($target, 'university_') => 'Website → Company profile → University',
            in_array($target, ['company_values', 'company_founding_story', 'company_full_story', 'company_timeline', 'company_awards'], true) => 'Website → Company profile → Values & story',
            str_starts_with($target, 'company_') => 'Website → Company profile → Company',
            str_starts_with($target, 'agreement_') => 'Website → Company profile → Agreement',
            str_starts_with($target, 'contact_'), in_array($target, ['featured_video_url', 'explainer_video_url'], true) => 'Website → Company profile → Contact extras',
            str_starts_with($target, 'press_'), $target === 'brand_colors' => 'Website → Company profile → Press',
            str_starts_with($target, 'privacy_') => 'Website → Company profile → Privacy',
            default => '—',
        };
    }

    /**
     * @return bool|'when_signed'
     */
    private static function required(mixed $value): bool|string
    {
        if (is_string($value)) {
            return str_contains($value, 'signed') ? 'when_signed' : false;
        }

        return $value === true;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private static function type(array $node, mixed $value): string
    {
        if (is_string($node['type'] ?? null)) {
            return $node['type'];
        }

        return is_array($value) && array_is_list($value) ? 'repeater' : 'text';
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, string>
     */
    private static function label(array $node, string $path): array
    {
        $label = $node['label'] ?? null;

        if (LocalizedValue::isTranslations($label)) {
            /** @var array<string, string> $label */
            return $label;
        }

        if (isset(self::LABELS[$path])) {
            return self::LABELS[$path];
        }

        $fallback = str_replace(['.', '_'], [' — ', ' '], $path);

        return ['ar' => $fallback, 'fr' => $fallback, 'en' => $fallback];
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private static function placeholder(array $node, mixed $value): ?string
    {
        if (is_string($node['placeholder'] ?? null)) {
            return $node['placeholder'];
        }

        if (is_string($value) && Placeholder::contains($value)) {
            return $value;
        }

        if (LocalizedValue::isTranslations($value) && Placeholder::contains($value)) {
            $text = $value['en'] ?? reset($value);

            return is_string($text) ? $text : null;
        }

        return null;
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
