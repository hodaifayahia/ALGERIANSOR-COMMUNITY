<?php

use App\Enums\Locale;
use App\Enums\SectionType;
use App\Models\Faculty;
use App\Models\Institution;
use App\Settings\CompanyProfileSettings;
use App\Support\Partners\AgreementRegistry;
use Database\Seeders\PublicSiteSeeder;
use Tests\Feature\PublicSite\Sections\Narrative\Support\NarrativeSections;

/*
 * who_we_are and partnership (contract §3.2): company facts only from the company profile CMS (placeholders
 * stripped in production), the university from the primary institution, the agreement through AgreementSource.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

it('presents who we are from the company profile in Arabic and French', function (): void {
    CompanyProfileSettings::fake([
        'company_mission' => ['ar' => 'رسالة المؤسسة', 'fr' => 'La mission', 'en' => 'The mission'],
        'company_vision' => ['ar' => 'رؤية المؤسسة', 'fr' => 'La vision', 'en' => 'The vision'],
        'company_founding_year' => 2021,
        'company_values' => [
            ['icon' => 'handshake', 'title' => ['ar' => 'التعاون', 'fr' => 'Coopération', 'en' => 'Cooperation'], 'description' => ['ar' => 'نعمل معًا']],
        ],
    ]);

    $section = NarrativeSections::section(SectionType::WhoWeAre);
    $ar = NarrativeSections::present($section, Locale::Ar);
    $fr = NarrativeSections::present($section, Locale::Fr);

    expect($ar->source->value)->toBe('static')
        ->and($ar->data)->toHaveKeys(['mission_label', 'vision_label', 'values_heading', 'story_heading', 'about_link', 'about_href', 'company_name', 'tagline', 'founding_year', 'summary', 'mission', 'vision', 'founding_story', 'values'])
        ->and($ar->data['mission'])->toBe('رسالة المؤسسة')
        ->and($fr->data['mission'])->toBe('La mission')
        ->and($fr->data)->not->toHaveKey('mission_lang')
        ->and($fr->data['about_href'])->toBe('/fr/about')
        ->and($ar->data['founding_year'])->toBe(2021)
        ->and($fr->data['values'])->toBe([['icon' => 'handshake', 'title' => 'Coopération', 'description' => 'نعمل معًا']]);
});

it('marks a company text filled only in Arabic with its language on the French page', function (): void {
    CompanyProfileSettings::fake(['company_mission' => ['ar' => 'رسالة بالعربية فقط', 'fr' => '[TO FILL: mission]', 'en' => null]]);
    NarrativeSections::stripPlaceholders();

    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::WhoWeAre), Locale::Fr);

    expect($payload->data['mission'])->toBe('رسالة بالعربية فقط')
        ->and($payload->data['mission_lang'])->toBe('ar');
});

it('never publishes placeholder company facts in production and hides an empty section', function (): void {
    $section = NarrativeSections::section(SectionType::WhoWeAre);

    expect(json_encode(NarrativeSections::present($section)->data))->toContain('[TO FILL');

    NarrativeSections::stripPlaceholders();

    expect(NarrativeSections::present($section))->toBeNull();
});

it('presents the partnership parties with the lead faculty and university of the primary institution', function (): void {
    $faculty = Faculty::factory()->create([
        'institution_id' => Institution::primaryId(),
        'name' => ['ar' => 'كلية الاختبار', 'fr' => 'Faculté test', 'en' => 'Test faculty'],
    ]);
    CompanyProfileSettings::fake(['university_lead_faculty_id' => $faculty->id]);

    $section = NarrativeSections::section(SectionType::Partnership);
    $fr = NarrativeSections::present($section, Locale::Fr);
    $parties = collect($fr->data['parties'])->keyBy('key');

    expect($fr->data)->toHaveKeys(['diagram_label', 'parties', 'agreement'])
        ->and($parties->keys()->all())->toBe(['faculty', 'algeriansor', 'students'])
        ->and($parties['faculty']['name'])->toBe('Faculté test')
        ->and($parties['faculty']['subtitle'])->toBe('Université de Ghardaïa')
        ->and($parties['faculty']['logo'])->toBeNull()
        ->and($parties['algeriansor']['name'])->toBe('ALGERIANSOR COMMUNITY')
        ->and($parties['students']['icon'])->toBe('users-round');
});

it('shows the agreement status from AgreementSource with a localized link', function (): void {
    app(AgreementRegistry::class)->primary()?->update([
        'title' => ['ar' => 'اتفاقية التعاون', 'fr' => 'Accord de coopération', 'en' => 'Cooperation agreement'],
        'status' => 'signed',
        'signed_at' => '2026-10-01',
    ]);

    $section = NarrativeSections::section(SectionType::Partnership);
    $agreement = NarrativeSections::present($section, Locale::En)->data['agreement'];

    expect($agreement)->toMatchArray(['status' => 'signed', 'signed_at' => '2026-10-01', 'link_href' => '/en/about#agreement']);

    NarrativeSections::setOptions($section, ['show_agreement_badge' => false]);

    expect(NarrativeSections::present($section, Locale::En)->data['agreement'])->toBeNull();
});

it('never shows a signing date on the badge of an agreement that is not signed yet', function (string $status): void {
    app(AgreementRegistry::class)->primary()?->update([
        'title' => ['ar' => 'اتفاقية التعاون', 'fr' => 'Accord de coopération', 'en' => 'Cooperation agreement'],
        'status' => $status,
        'signed_at' => '2026-10-01',
    ]);

    $agreement = NarrativeSections::present(NarrativeSections::section(SectionType::Partnership), Locale::En)->data['agreement'];

    expect($agreement)->toMatchArray(['status' => $status, 'signed_at' => null]);
})->with(['proposed', 'under_negotiation']);

it('hides the agreement badge while the agreement title is an unfilled placeholder in production', function (): void {
    app(AgreementRegistry::class)->primary()?->replaceTranslations('title', ['ar' => '[TO FILL: title]', 'fr' => '[TO FILL: titre]'])->save();
    NarrativeSections::stripPlaceholders();

    expect(NarrativeSections::present(NarrativeSections::section(SectionType::Partnership))->data['agreement'])->toBeNull();
});
