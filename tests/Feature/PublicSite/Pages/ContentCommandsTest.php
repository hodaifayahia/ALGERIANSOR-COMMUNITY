<?php

use App\Console\Commands\ContentCheckCommand;
use App\Console\Commands\ContentToFillCommand;
use App\Enums\AgreementStatus;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use App\Models\PageSection;
use App\Settings\CompanyProfileSettings;
use App\Settings\GeneralSettings;
use App\Support\Partners\AgreementRegistry;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\CompanyProfileManifest;
use App\Support\PublicSite\Placeholder;
use Illuminate\Support\Facades\Artisan;
use Spatie\LaravelSettings\Migrations\SettingsMigration;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

/*
 * `asr:content-check` and `asr:content-to-fill` (contract §9.2b, owner decision 0.3.7).
 */

beforeEach(function (): void {
    PagesFixtures::seedSite();
});

/**
 * The settings migration that marks the untouched Phase 1 address as to fill.
 */
function addressToFillMigration(): SettingsMigration
{
    return require database_path('settings/2026_11_18_300200_mark_general_address_to_fill.php');
}

/**
 * The address seeded by the Phase 1 settings migration (never given by the owner).
 *
 * @return array<string, string>
 */
function phaseOneAddress(): array
{
    return [
        'ar' => 'جامعة غرداية، غرداية 47000، الجزائر',
        'fr' => 'Université de Ghardaïa, Ghardaïa 47000, Algérie',
        'en' => 'University of Ghardaïa, Ghardaïa 47000, Algeria',
    ];
}

/**
 * A production-like state where every published fact is filled: placeholders of the company profile replaced, the
 * required typed facts set, the contact e-mail and address set and the team sections hidden (team members are not
 * published yet).
 */
function fillPublishedContent(): void
{
    $settings = app(CompanyProfileSettings::class);
    $fill = function (mixed $value) use (&$fill): mixed {
        if (is_string($value)) {
            return Placeholder::contains($value) ? 'Texte rempli' : $value;
        }

        return is_array($value) ? array_map($fill, $value) : $value;
    };

    foreach ($settings->toArray() as $property => $value) {
        $settings->{$property} = $fill($value);
    }

    $settings->company_founding_year = 2020;
    $settings->save();

    // The ASR agreement lives in the registry (ADR P8-E): the primary agreement seeded by PublicSiteSeeder.
    $agreement = app(AgreementRegistry::class)->primary();
    $agreement?->forceFill([
        'title' => $fill($agreement->getTranslations('title')),
        'objectives' => $fill($agreement->getTranslations('objectives')),
        'reference' => $fill($agreement->reference),
        'responsible_persons' => $fill($agreement->responsible_persons),
        'parties' => $fill($agreement->parties),
        'commitments' => $fill($agreement->commitments),
        'signatories' => $fill($agreement->signatories),
    ])->save();

    $general = app(GeneralSettings::class);
    $general->contact_email = 'contact@asr.example';
    $general->address = ['ar' => 'عنوان مُعبّأ', 'fr' => 'Adresse remplie', 'en' => 'Filled address'];
    $general->save();

    PageSection::query()->where('type', SectionType::Team->value)->update(['is_visible' => false]);
}

it('fails with --fail while the seeded placeholders are published', function (): void {
    $this->artisan('asr:content-check', ['--fail' => true])->assertExitCode(1);
});

it('reports but does not fail without --fail outside production', function (): void {
    $this->artisan('asr:content-check')->assertExitCode(0);
});

it('passes on a production-like state where every published fact is filled', function (): void {
    fillPublishedContent();

    $blocking = array_filter(ContentCheckCommand::audit(), fn (array $finding): bool => $finding['blocking']);

    expect($blocking)->toBe([]);
    $this->artisan('asr:content-check', ['--fail' => true])->assertExitCode(0);
});

it('fails in production even without --fail', function (): void {
    $this->app['env'] = 'production';

    try {
        $this->artisan('asr:content-check')->assertExitCode(1);
    } finally {
        $this->app['env'] = 'testing';
    }
});

it('fails when a visible section shows a placeholder and passes once the section is hidden', function (): void {
    fillPublishedContent();
    $section = PagesFixtures::section(PublicPageKey::About, SectionType::StoryTimeline);
    $section->update(['content' => [...($section->content ?? []), 'story_heading' => ['ar' => '[TO FILL: عنوان]']]]);

    $this->artisan('asr:content-check', ['--fail' => true])->assertExitCode(1);

    $section->update(['is_visible' => false]);

    $this->artisan('asr:content-check', ['--fail' => true])->assertExitCode(0);

    expect(collect(ContentCheckCommand::audit())->firstWhere('field', 'content.story_heading')['status'] ?? null)->toBe(ContentCheckCommand::HIDDEN);
});

it('fails when a required fact is empty while a section showing it is visible', function (): void {
    fillPublishedContent();
    $settings = app(CompanyProfileSettings::class);
    $settings->company_founding_year = null;
    $settings->save();

    $this->artisan('asr:content-check', ['--fail' => true])->assertExitCode(1);

    PageSection::query()->whereIn('type', ['who_we_are', 'story_timeline', 'official_descriptions'])->update(['is_visible' => false]);

    $this->artisan('asr:content-check', ['--fail' => true])->assertExitCode(0);
});

it('requires the signing date through AgreementSource once the agreement is signed', function (): void {
    fillPublishedContent();
    $agreement = app(AgreementRegistry::class)->primary();
    $agreement?->update([
        'status' => AgreementStatus::Signed,
        'signatories' => [['party' => 'university', 'name' => 'Signataire', 'title' => ['ar' => 'رئيس الجامعة']]],
        'start_date' => '2026-10-02',
        'signed_at' => null,
    ]);

    $findings = collect(ContentCheckCommand::audit());

    expect($findings->firstWhere('field', 'agreement.signed_at'))->toMatchArray(['status' => ContentCheckCommand::MISSING_REQUIRED, 'blocking' => true]);
    $this->artisan('asr:content-check', ['--fail' => true])->assertExitCode(1);

    $agreement?->update(['signed_at' => '2026-10-01']);

    $this->artisan('asr:content-check', ['--fail' => true])->assertExitCode(0);
});

it('keeps the seeded signatory placeholders hidden until the agreement is signed, then blocks them', function (): void {
    fillPublishedContent();
    $agreement = app(AgreementRegistry::class)->primary();
    $agreement?->update(['signatories' => CompanyProfileManifest::defaults()['agreement_signatories']]);

    expect($agreement?->status)->toBe(AgreementStatus::Proposed)
        ->and(Placeholder::contains($agreement?->signatories))->toBeTrue()
        ->and(collect(ContentCheckCommand::audit())->firstWhere('field', 'agreement.signatories'))
        ->toMatchArray(['status' => ContentCheckCommand::HIDDEN, 'blocking' => false]);
    $this->artisan('asr:content-check', ['--fail' => true])->assertExitCode(0);

    $agreement?->update(['status' => AgreementStatus::Signed, 'signed_at' => '2026-10-01', 'start_date' => '2026-10-02']);

    expect(collect(ContentCheckCommand::audit())->firstWhere('field', 'agreement.signatories'))
        ->toMatchArray(['status' => ContentCheckCommand::PLACEHOLDER, 'blocking' => true]);
    $this->artisan('asr:content-check', ['--fail' => true])->assertExitCode(1);
});

it('replaces the untouched Phase 1 address with the to-fill placeholder, which the check blocks once', function (): void {
    $placeholder = CompanyProfileManifest::field('contact.address')?->value;

    // A fresh install stores the manifest placeholder, like GeneralSettings::defaults().
    expect(Placeholder::contains($placeholder))->toBeTrue()
        ->and(app(GeneralSettings::class)->address)->toEqual($placeholder)
        ->and(GeneralSettings::defaults()['address'])->toBe($placeholder);

    // A database migrated before still holds the Phase 1 address (here with the locales in another order).
    fillPublishedContent();
    $general = app(GeneralSettings::class);
    $general->address = array_reverse(phaseOneAddress(), true);
    $general->save();

    addressToFillMigration()->up();
    app()->forgetScopedInstances();

    expect(app(GeneralSettings::class)->address)->toEqual($placeholder)
        ->and(array_values(array_filter(ContentCheckCommand::audit(), fn (array $finding): bool => str_contains($finding['field'], 'address'))))->toBe([[
            'location' => 'Settings → General settings',
            'field' => 'contact.address → general.address',
            'status' => ContentCheckCommand::PLACEHOLDER,
            'blocking' => true,
        ]]);
    $this->artisan('asr:content-check', ['--fail' => true])->assertExitCode(1);

    PagesFixtures::production();
    expect(CompanyProfile::contact('en')['address'])->toBeNull();

    addressToFillMigration()->down();
    app()->forgetScopedInstances();

    expect(app(GeneralSettings::class)->address)->toEqual(phaseOneAddress());
});

it('keeps an address the owner edited, even one close to the Phase 1 text', function (): void {
    fillPublishedContent();
    $edited = [...phaseOneAddress(), 'en' => 'Programme office, University of Ghardaïa, Algeria'];
    $general = app(GeneralSettings::class);
    $general->address = $edited;
    $general->save();

    addressToFillMigration()->up();
    app()->forgetScopedInstances();

    expect(app(GeneralSettings::class)->address)->toEqual($edited)
        ->and(collect(ContentCheckCommand::audit())->firstWhere('field', 'contact.address → general.address'))->toBeNull();
    $this->artisan('asr:content-check', ['--fail' => true])->assertExitCode(0);
});

it('checks the university name and lists its missing website and logo as optional rows in JSON', function (): void {
    fillPublishedContent();

    expect(Artisan::call('asr:content-check', ['--json' => true]))->toBe(0);

    $report = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
    $logo = collect($report['findings'])->firstWhere('field', 'university.logo → institution.primary.logo');

    expect($report['blocking'])->toBe(0)
        ->and($logo)->toBe([
            'location' => 'Members → Institutions → Université de Ghardaïa',
            'field' => 'university.logo → institution.primary.logo',
            'status' => 'optional',
        ]);

    $findings = collect(ContentCheckCommand::audit());

    expect($findings->firstWhere('field', 'university.website → institution.primary.website')['status'] ?? null)->toBe(ContentCheckCommand::OPTIONAL)
        ->and($findings->firstWhere('field', 'university.name → institution.primary.name'))->toBeNull();
});

it('keeps docs/CONTENT_TO_FILL.md in sync with the manifest', function (): void {
    $this->artisan('asr:content-to-fill', ['--check' => true])->assertExitCode(0);

    $markdown = ContentToFillCommand::render();

    expect($markdown)->toBe(ContentToFillCommand::render())
        ->toContain('`university.logo → institution.primary.logo`')
        ->toContain('Members → Institutions → Université de Ghardaïa')
        ->toContain('`privacy.anpdp_reference`')
        ->toContain('`team.company_members → team_members.community`', '| `community` |')
        ->toContain('`install.sign_in`');
});

it('fails --check when the file is stale and rewrites it without --check', function (): void {
    $relative = 'storage/framework/testing/content-to-fill-'.getmypid().'.md';
    $path = base_path($relative);
    @mkdir(dirname($path), 0755, true);
    file_put_contents($path, "# Outdated\n");

    try {
        $this->artisan('asr:content-to-fill', ['--check' => true, '--path' => $relative])->assertExitCode(1);
        $this->artisan('asr:content-to-fill', ['--path' => $relative])->assertExitCode(0);

        expect(file_get_contents($path))->toBe(ContentToFillCommand::render());
        $this->artisan('asr:content-to-fill', ['--check' => true, '--path' => $relative])->assertExitCode(0);
    } finally {
        @unlink($path);
    }
});
