<?php

use App\Enums\AgreementStatus;
use App\Enums\Locale;
use App\Models\Faculty;
use App\Models\Institution;
use App\Settings\CompanyProfileSettings;
use App\Settings\GeneralSettings;
use App\Support\Partners\AgreementRegistry;
use App\Support\PublicSite\Agreements\AgreementSource;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\CompanyProfileManifest;
use App\Support\PublicSite\LocalizedUrl;
use Inertia\Testing\AssertableInertia;

/*
 * The company profile readers (contract §2.4, §2.6, P3-O): manifest, CompanyProfile, AgreementSource, and the
 * legal pages' privacy props.
 */

it('reads the university from the primary institution, with no logo until one is uploaded', function (): void {
    Institution::primary()->update(['website' => 'javascript:alert(1)']);

    expect(CompanyProfile::university('fr'))->toBe([
        'name' => 'Université de Ghardaïa',
        'short_name' => Institution::primary()->getTranslation('short_name', 'fr') ?: null,
        'url' => null,
        'logo' => null,
    ]);
});

it('reads the lead faculty among the primary institution faculties only', function (): void {
    $faculty = Faculty::factory()->create(['institution_id' => Institution::primaryId()]);
    $foreign = Faculty::factory()->create(['institution_id' => createInstitution()->id]);

    CompanyProfileSettings::fake(['university_lead_faculty_id' => $faculty->id]);
    expect(CompanyProfile::leadFaculty('ar')['name'] ?? null)->toBe($faculty->getTranslation('name', 'ar'));

    CompanyProfileSettings::fake(['university_lead_faculty_id' => $foreign->id]);
    expect(CompanyProfile::leadFaculty('ar'))->toBeNull();
});

it('strips placeholders outside the placeholder environments', function (): void {
    config(['asr.public_site.placeholder_environments' => []]);

    expect(CompanyProfile::text('company_mission', 'fr'))->toBeNull()
        ->and(CompanyProfile::text('company_name', 'fr'))->toBe('ALGERIANSOR COMMUNITY');
});

it('builds the contact block and an OpenStreetMap link from the coordinates', function (): void {
    GeneralSettings::fake(['contact_email' => 'asr@univ-ghardaia.dz', 'contact_phone' => '029 00 00 00']);
    CompanyProfileSettings::fake(['contact_map_latitude' => 32.4909, 'contact_map_longitude' => 3.6735, 'contact_press_email' => null]);

    expect(CompanyProfile::contact('ar'))->toMatchArray([
        'email' => 'asr@univ-ghardaia.dz',
        'phone' => '029 00 00 00',
        'map_url' => 'https://www.openstreetmap.org/?mlat=32.4909&mlon=3.6735#map=17/32.4909/3.6735',
        'press_email' => 'asr@univ-ghardaia.dz',
    ]);
});

it('maps every manifest path it names to a field of the manifest', function (): void {
    $paths = array_map(fn ($field): string => $field->path, CompanyProfileManifest::fields());

    expect(array_diff(array_keys(CompanyProfileManifest::PROPERTY_MAP), $paths))->toBe([])
        ->and($paths)->toContain('privacy.anpdp_reference', 'team.company_members', 'media_mentions');
});

it('seeds the settings defaults from the manifest with rule P3-E', function (): void {
    $defaults = CompanyProfileManifest::defaults();

    expect($defaults['company_name'])->toBe(['ar' => 'ALGERIANSOR COMMUNITY', 'fr' => 'ALGERIANSOR COMMUNITY', 'en' => 'ALGERIANSOR COMMUNITY'])
        ->and($defaults['company_mission']['fr'])->toStartWith('[TO FILL')
        ->and($defaults['company_name_ar'])->toStartWith('[TO FILL')
        ->and($defaults['company_founding_year'])->toBeNull()
        ->and($defaults['company_website'])->toBeNull()
        ->and($defaults['agreement_status'])->toBe('proposed')
        ->and($defaults['company_values'])->toHaveCount(4)
        ->and($defaults['agreement_commitments'][0]['progress'])->toBe(0)
        ->and($defaults['privacy_anpdp_reference'])->toBeNull()
        ->and(CompanyProfileManifest::leadFacultyCode())->toBe('FSECG');
});

it('describes the maps_to targets and the additional fields', function (): void {
    $logo = CompanyProfileManifest::field('university.logo');
    $anpdp = CompanyProfileManifest::field('privacy.anpdp_reference');

    expect($logo?->property)->toBeNull()
        ->and($logo?->mapsTo)->toBe('institution.primary.logo')
        ->and($logo?->adminLocation)->toBe('Members → Institutions → Université de Ghardaïa')
        ->and($anpdp?->property)->toBe('privacy_anpdp_reference')
        ->and($anpdp?->usage)->toBe(['legal_privacy'])
        ->and(CompanyProfileManifest::field('agreement.signed_at')?->required)->toBe('when_signed');
});

it('names where the agreement document is edited and labels the media mentions', function (): void {
    $document = CompanyProfileManifest::field('agreement.document');
    $mentions = CompanyProfileManifest::field('media_mentions');

    expect($document?->adminLocation)->toBe('Partnerships → Agreements → ASR agreement')
        ->and($document?->target())->toBe('agreement_document')
        ->and($mentions?->label)->toBe(['ar' => 'الظهور الإعلامي', 'fr' => 'Mentions dans les médias', 'en' => 'Media mentions'])
        ->and($mentions?->label)->toBe([
            'ar' => __('models.media_mention.plural', [], 'ar'),
            'fr' => __('models.media_mention.plural', [], 'fr'),
            'en' => __('models.media_mention.plural', [], 'en'),
        ]);
});

it('reads the agreement through AgreementSource with the placeholder rule', function (): void {
    config(['asr.public_site.placeholder_environments' => []]);
    $primary = app(AgreementRegistry::class)->ensurePrimaryFromManifest();

    $source = app(AgreementSource::class);
    $agreement = $source->current('en');

    expect($agreement?->title)->toBe('Cooperation agreement on the Algerian Social Responsibility programme')
        ->and($agreement?->status)->toBe(AgreementStatus::Proposed)
        ->and($agreement?->objectives)->toBeNull()
        ->and($agreement?->signatories)->toBe([])
        ->and($agreement?->commitments)->toHaveCount(3)
        ->and($source->requiredFields())->toMatchArray(['agreement.title' => true, 'agreement.signed_at' => 'when_signed'])
        ->and($source->rawValue('agreement.objectives')['en'] ?? null)->toStartWith('[TO FILL');

    $primary?->replaceTranslations('title', ['ar' => '[TO FILL: x]'])->save();
    expect(app(AgreementSource::class)->current('en'))->toBeNull();
});

it('gives the legal pages the privacy props from config and the profile', function (): void {
    GeneralSettings::fake(['contact_email' => 'asr@univ-ghardaia.dz']);

    $this->get(LocalizedUrl::route('privacy', [], Locale::En))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('privacy.updated_at', config('asr.privacy.policy_updated_at'))
            ->where('privacy.retention.contact_days', (int) config('asr.privacy.contact_retention_days'))
            ->where('privacy.retention.conversion_days', 395)
            ->where('privacy.retention.visitor_cookie_days', 180)
            ->where('privacy.anpdp_reference', null)
            ->where('privacy.controller.name', 'University of Ghardaïa')
            ->where('privacy.controller.email', 'asr@univ-ghardaia.dz')
            ->where('contactEmail', 'asr@univ-ghardaia.dz')
            ->has('seo.canonical'));
});
