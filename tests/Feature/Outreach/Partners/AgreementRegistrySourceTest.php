<?php

use App\Enums\AgreementStatus;
use App\Enums\AgreementType;
use App\Filament\Admin\Pages\Settings\ManageCompanyProfileSettings;
use App\Filament\Admin\Resources\Agreements\AgreementResource;
use App\Models\Agreement;
use App\Settings\CompanyProfileSettings;
use App\Support\Partners\AgreementRegistry;
use App\Support\Partners\RegistryAgreementSource;
use App\Support\PublicSite\Agreements\AgreementSource;
use Database\Seeders\DemoAgreementSeeder;
use Database\Seeders\DemoPartnerSeeder;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\LaravelSettings\Migrations\SettingsMigration;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

/*
 * ADR-062 rebind (Phase 8 contract P8-D, P8-E, §13 p8-partners): AgreementSource reads the registry's primary
 * agreement; the settings migration moves the `company_profile.agreement_*` values into the registry; PublicSiteSeeder
 * writes the manifest agreement once; the company-profile page no longer edits the agreement.
 */

function moveAgreementSettingsMigration(): SettingsMigration
{
    return require database_path('settings/2026_11_22_800090_move_agreement_settings_to_registry.php');
}

/**
 * @param  array<string, mixed>  $values
 */
function storeAgreementSettings(array $values): void
{
    foreach ($values as $name => $payload) {
        DB::table('settings')->updateOrInsert(
            ['group' => 'company_profile', 'name' => $name],
            ['locked' => false, 'payload' => json_encode($payload)],
        );
    }
}

it('binds AgreementSource to the registry and reads the primary agreement, never the first record', function (): void {
    expect(app(AgreementSource::class))->toBeInstanceOf(RegistryAgreementSource::class)
        ->and(app(AgreementSource::class)->current('en'))->toBeNull();

    $partner = Agreement::factory()->create();
    $primary = Agreement::factory()->primary()->create([
        'objectives' => ['ar' => 'الأهداف', 'en' => 'Objectives'],
        'parties' => [['name' => ['ar' => 'جامعة غرداية', 'en' => 'University of Ghardaïa'], 'represented_by' => null], ['name' => ['ar' => '']]],
        'commitments' => [['party' => 'university', 'text' => ['en' => 'Rooms'], 'progress' => 250]],
        'signatories' => [['party' => 'algeriansor', 'name' => 'Signatory', 'title' => ['en' => 'President']]],
    ]);

    $summary = app(AgreementSource::class)->current('en');

    expect($summary?->title)->toBe('Algerian Social Responsibility agreement')
        ->and($summary?->status)->toBe(AgreementStatus::Signed)
        ->and($summary?->type)->toBe(AgreementType::Framework)
        ->and($summary?->objectives)->toBe('Objectives')
        ->and($summary?->parties)->toBe([['name' => 'University of Ghardaïa', 'represented_by' => null]])
        ->and($summary?->commitments)->toBe([['party' => 'university', 'text' => 'Rooms', 'progress' => 100]])
        ->and($summary?->signatories)->toBe([['party' => 'algeriansor', 'name' => 'Signatory', 'title' => 'President']])
        ->and($summary?->signedAt?->toDateString())->toBe($primary->signed_at?->toDateString());

    $partner->delete();
    Agreement::factory()->create();
    Agreement::factory()->primary()->create(['title' => ['ar' => 'اتفاقية أحدث']]);

    expect(app(AgreementSource::class)->current('ar')?->title)->toBe('اتفاقية المسؤولية الاجتماعية الجزائرية');
});

it('keeps the required fields and raw values of the manifest paths', function (): void {
    $primary = Agreement::factory()->primary()->create(['reference' => 'ASR/1', 'responsible_persons' => 'Suivi']);
    $source = app(AgreementSource::class);

    expect($source->requiredFields())->toMatchArray(['agreement.title' => true, 'agreement.signed_at' => 'when_signed'])
        ->and($source->rawValue('agreement.title'))->toEqual($primary->getTranslations('title'))
        ->and($source->rawValue('agreement.status'))->toBe('signed')
        ->and($source->rawValue('agreement.type'))->toBe('framework')
        ->and($source->rawValue('agreement.reference_number'))->toBe('ASR/1')
        ->and($source->rawValue('agreement.signed_at'))->toBe($primary->signed_at?->toDateString())
        ->and($source->rawValue('agreement.responsible_persons'))->toBe('Suivi')
        ->and($source->rawValue('agreement.document'))->toBeNull()
        ->and($source->rawValue('company.name'))->toBeNull();

    $primary->addMediaFromString(DemoAgreementSeeder::demoPdf('X'))->usingFileName('asr.pdf')->toMediaCollection(Agreement::DOCUMENT_COLLECTION);

    expect(app(AgreementSource::class)->rawValue('agreement.document'))->toBe('asr.pdf');
});

it('moves every stored agreement setting into a primary agreement, then deletes the properties', function (): void {
    storeAgreementSettings([
        'agreement_title' => ['ar' => 'اتفاقية التعاون', 'fr' => 'Accord', 'en' => null],
        'agreement_status' => 'active',
        'agreement_type' => 'framework',
        'agreement_parties' => [['name' => ['ar' => 'جامعة غرداية'], 'represented_by' => ['ar' => 'الكلية']]],
        'agreement_commitments' => [['party' => 'university', 'text' => ['ar' => 'التزام'], 'progress' => 40]],
        'agreement_objectives' => ['ar' => 'الأهداف', 'fr' => null, 'en' => null],
        'agreement_reference' => 'REF-9',
        'agreement_signed_at' => '2026-09-01',
        'agreement_start_date' => '2026-09-15',
        'agreement_end_date' => '2029-09-14',
        'agreement_signatories' => [['party' => 'university', 'name' => 'Recteur', 'title' => ['ar' => 'مدير الجامعة']]],
        'agreement_responsible_persons' => 'Coordinateurs',
    ]);

    moveAgreementSettingsMigration()->up();

    $agreement = Agreement::query()->sole();

    expect($agreement->is_primary)->toBeTrue()
        ->and($agreement->getTranslations('title'))->toBe(['ar' => 'اتفاقية التعاون', 'fr' => 'Accord'])
        ->and($agreement->status)->toBe(AgreementStatus::Active)
        ->and($agreement->type)->toBe(AgreementType::Framework)
        ->and($agreement->parties)->toBe([['name' => ['ar' => 'جامعة غرداية'], 'represented_by' => ['ar' => 'الكلية']]])
        ->and($agreement->commitments)->toEqual([['party' => 'university', 'text' => ['ar' => 'التزام'], 'progress' => 40]])
        ->and($agreement->getTranslations('objectives'))->toBe(['ar' => 'الأهداف'])
        ->and($agreement->reference)->toBe('REF-9')
        ->and($agreement->signed_at?->toDateString())->toBe('2026-09-01')
        ->and($agreement->start_date?->toDateString())->toBe('2026-09-15')
        ->and($agreement->end_date?->toDateString())->toBe('2029-09-14')
        ->and($agreement->signatories)->toEqual([['party' => 'university', 'name' => 'Recteur', 'title' => ['ar' => 'مدير الجامعة']]])
        ->and($agreement->responsible_persons)->toBe('Coordinateurs')
        ->and(DB::table('settings')->where('group', 'company_profile')->where('name', 'like', 'agreement_%')->count())->toBe(0)
        ->and(app(CompanyProfileSettings::class)->refresh()->company_name)->not->toBeNull();
});

it('creates no agreement without a title or for the untouched manifest defaults', function (): void {
    storeAgreementSettings(['agreement_title' => ['ar' => '', 'fr' => null, 'en' => null], 'agreement_status' => 'signed']);
    moveAgreementSettingsMigration()->up();

    $stored = fn (): int => DB::table('settings')->where('group', 'company_profile')->whereIn('name', array_keys(AgreementRegistry::PROFILE_COLUMNS))->count();

    expect(Agreement::query()->count())->toBe(0)->and($stored())->toBe(0);

    storeAgreementSettings(AgreementRegistry::manifestValues());
    expect($stored())->toBe(12);
    moveAgreementSettingsMigration()->up();

    expect(Agreement::query()->count())->toBe(0)->and($stored())->toBe(0);
});

it('lets PublicSiteSeeder write the manifest agreement once, never over a deleted one', function (): void {
    PagesFixtures::seedSite();
    PagesFixtures::seedSite();

    $primary = Agreement::query()->sole();

    expect($primary->is_primary)->toBeTrue()
        ->and($primary->getTranslation('title', 'en'))->toBe('Cooperation agreement on the Algerian Social Responsibility programme')
        ->and($primary->status)->toBe(AgreementStatus::Proposed)
        ->and($primary->commitments)->toHaveCount(3);

    $primary->delete();
    $this->seed(PublicSiteSeeder::class);

    expect(Agreement::withTrashed()->count())->toBe(1);
});

it('seeds the demo agreements idempotently without touching the ASR agreement', function (): void {
    PagesFixtures::fakeDisks();
    PagesFixtures::seedSite();
    $this->seed(DemoPartnerSeeder::class);
    $this->seed(DemoAgreementSeeder::class);
    $this->seed(DemoAgreementSeeder::class);

    expect(Agreement::query()->where('reference', 'like', 'DEMO-AGR-%')->count())->toBe(4)
        ->and(Agreement::query()->where('is_primary', true)->count())->toBe(1)
        ->and(Agreement::query()->where('reference', 'DEMO-AGR-2026-01')->sole()->hasDocument())->toBeTrue();
});

it('removes the agreement fields from the company-profile page and links to the registry', function (): void {
    asAdmin();

    expect(property_exists(CompanyProfileSettings::class, 'agreement_title'))->toBeFalse()
        ->and(array_filter(array_keys(CompanyProfileSettings::defaults()), fn (string $key): bool => str_starts_with($key, 'agreement_')))->toBe([]);

    Livewire::test(ManageCompanyProfileSettings::class)
        ->assertFormFieldDoesNotExist('agreement_title')
        ->assertFormFieldDoesNotExist('agreement_status')
        ->assertSee(__('agreements.company_profile.heading'))
        ->assertSee(AgreementResource::getUrl(), false);
});
