<?php

use App\Enums\AgreementStatus;
use App\Enums\AgreementType;
use App\Filament\Admin\Resources\Agreements\AgreementResource;
use App\Filament\Admin\Resources\Agreements\Pages\CreateAgreement;
use App\Filament\Admin\Resources\Agreements\Pages\EditAgreement;
use App\Filament\Admin\Resources\Agreements\Pages\ListAgreements;
use App\Filament\Admin\Resources\Agreements\Pages\ViewAgreement;
use App\Models\Activity;
use App\Models\Agreement;
use App\Support\Partners\AgreementRegistry;
use Database\Seeders\DemoAgreementSeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Feature\Outreach\Support\OutreachWorld;
use Tests\Feature\PublicSite\Pages\Support\PagesFixtures;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * The agreements registry in /admin (Phase 8 contract §8.2, §13 p8-partners): CRUD with translations and repeaters,
 * signing-details rules, the signed PDF on the private disk, the ASR (primary) agreement, read-only access of
 * institution administrators to the agreements linked to their institution.
 */

beforeEach(function (): void {
    PagesFixtures::fakeDisks();
    $this->world = OutreachWorld::create();
    Filament::setCurrentPanel('admin');
    actingAs($this->world->national);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function agreementFormData(array $overrides = []): array
{
    return array_replace([
        'status' => AgreementStatus::Proposed->value,
        'type' => AgreementType::Partnership->value,
        'reference' => 'ASR/2026/07',
        'title' => ['ar' => 'اتفاقية شراكة مع جمعية واحة الخير', 'fr' => 'Convention avec Oasis du bien', 'en' => null],
        'objectives' => ['ar' => 'تنظيم حملات تطوعية مشتركة.', 'fr' => null, 'en' => null],
        'parties' => [
            ['name' => ['ar' => 'جامعة غرداية', 'fr' => null, 'en' => null], 'represented_by' => ['ar' => 'الكلية الرائدة', 'fr' => null, 'en' => null]],
        ],
        'commitments' => [
            ['party' => 'university', 'text' => ['ar' => 'توفير القاعات', 'fr' => null, 'en' => null], 'progress' => 40],
        ],
        'signatories' => [],
        'responsible_persons' => 'منسق الشراكات',
    ], $overrides);
}

it('creates an agreement with its translations, repeaters, organisation, linked institution and author', function (): void {
    $w = $this->world;

    Livewire::test(CreateAgreement::class)
        ->fillForm(agreementFormData(['organization_id' => $w->organization->id, 'institution_id' => $w->a->id]))
        ->call('create')
        ->assertHasNoFormErrors();

    $agreement = Agreement::query()->where('reference', 'ASR/2026/07')->sole();

    expect($agreement->getTranslation('title', 'ar'))->toBe('اتفاقية شراكة مع جمعية واحة الخير')
        ->and($agreement->getTranslation('title', 'fr'))->toBe('Convention avec Oasis du bien')
        ->and($agreement->status)->toBe(AgreementStatus::Proposed)
        ->and($agreement->type)->toBe(AgreementType::Partnership)
        ->and($agreement->organization_id)->toBe($w->organization->id)
        ->and($agreement->institution_id)->toBe($w->a->id)
        ->and($agreement->created_by)->toBe($w->national->id)
        ->and($agreement->is_primary)->toBeFalse()
        ->and($agreement->commitments[0])->toMatchArray(['party' => 'university', 'progress' => 40])
        ->and($agreement->parties[0]['name']['ar'])->toBe('جامعة غرداية');
});

it('requires the signing details while the agreement is signed or active, and an end date after the start', function (): void {
    Livewire::test(CreateAgreement::class)
        ->fillForm(agreementFormData(['status' => AgreementStatus::Signed->value]))
        ->call('create')
        ->assertHasFormErrors(['signed_at' => 'required', 'start_date' => 'required', 'signatories' => 'required']);

    Livewire::test(CreateAgreement::class)
        ->fillForm(agreementFormData(['title' => ['ar' => '', 'fr' => 'Titre', 'en' => null], 'start_date' => '2026-10-01', 'end_date' => '2026-09-01']))
        ->call('create')
        ->assertHasFormErrors(['title.ar' => 'required', 'end_date']);

    Livewire::test(CreateAgreement::class)
        ->fillForm(agreementFormData([
            'status' => AgreementStatus::Active->value,
            'signed_at' => '2026-09-20',
            'start_date' => '2026-10-01',
            'end_date' => '2028-09-30',
            'signatories' => [['party' => 'algeriansor', 'name' => 'رئيس الجمعية', 'title' => ['ar' => 'الرئيس', 'fr' => null, 'en' => null]]],
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Agreement::query()->where('status', AgreementStatus::Active->value)->sole()->signatories[0]['name'])->toBe('رئيس الجمعية');
});

it('stores the signed PDF on the private disk and refuses other files and oversized ones', function (): void {
    $agreement = $this->world->otherAgreement;

    Livewire::test(EditAgreement::class, ['record' => $agreement->uuid])
        ->fillForm(['signed_document' => UploadedFile::fake()->create('scan.png', 20, 'image/png')])
        ->call('save')
        ->assertHasFormErrors(['signed_document']);

    config(['asr.agreements.agreement_document_max_kb' => 50]);

    Livewire::test(EditAgreement::class, ['record' => $agreement->uuid])
        ->fillForm(['signed_document' => UploadedFile::fake()->create('big.pdf', 80, 'application/pdf')])
        ->call('save')
        ->assertHasFormErrors(['signed_document']);

    Livewire::test(EditAgreement::class, ['record' => $agreement->uuid])
        ->fillForm(['signed_document' => UploadedFile::fake()->createWithContent('signed.pdf', DemoAgreementSeeder::demoPdf('T'))])
        ->call('save')
        ->assertHasNoFormErrors();

    $media = $agreement->refresh()->getFirstMedia(Agreement::DOCUMENT_COLLECTION);

    expect($media)->not->toBeNull()
        ->and($media?->disk)->toBe('local')
        ->and($agreement->hasDocument())->toBeTrue();

    get(AgreementResource::getUrl('view', ['record' => $agreement->uuid]))
        ->assertOk()
        ->assertSee(route('agreements.files.show', $media?->uuid), false);
});

it('keeps exactly one ASR agreement when another one is set, and audits the change', function (): void {
    $w = $this->world;

    Livewire::test(ViewAgreement::class, ['record' => $w->otherAgreement->uuid])
        ->callAction('markPrimary')
        ->assertNotified();

    expect(Agreement::query()->where('is_primary', true)->pluck('id')->all())->toBe([$w->otherAgreement->id])
        ->and(app(AgreementRegistry::class)->primary()?->is($w->otherAgreement))->toBeTrue()
        ->and(Activity::query()
            ->where('subject_type', $w->otherAgreement->getMorphClass())
            ->where('subject_id', $w->otherAgreement->id)
            ->where('event', AgreementRegistry::EVENT_PRIMARY_SET)
            ->where('causer_id', $w->national->id)
            ->count())->toBe(1);

    Livewire::test(ViewAgreement::class, ['record' => $w->otherAgreement->uuid])
        ->assertActionHidden('markPrimary');
});

it('refuses to set a deleted agreement or to let others set the ASR agreement', function (): void {
    $w = $this->world;
    $registry = app(AgreementRegistry::class);

    expect(fn () => $registry->markPrimary($w->admin['a'], $w->partnerAgreement))->toThrow(AuthorizationException::class);

    $w->otherAgreement->delete();

    expect(fn () => $registry->markPrimary($w->national, $w->otherAgreement))->toThrow(AuthorizationException::class)
        ->and($w->primaryAgreement->refresh()->is_primary)->toBeTrue()
        ->and(Agreement::withTrashed()->where('is_primary', true)->count())->toBe(1);
});

it('lists, deletes and restores agreements for national administrators', function (): void {
    $w = $this->world;

    Livewire::test(ListAgreements::class)
        ->assertCanSeeTableRecords([$w->partnerAgreement, $w->otherAgreement, $w->primaryAgreement])
        ->filterTable('status', AgreementStatus::Signed->value)
        ->assertCanSeeTableRecords([$w->partnerAgreement, $w->primaryAgreement])
        ->assertCanNotSeeTableRecords([$w->otherAgreement]);

    Livewire::test(EditAgreement::class, ['record' => $w->otherAgreement->uuid])->callAction(DeleteAction::class);
    expect($w->otherAgreement->refresh()->trashed())->toBeTrue();

    Livewire::test(EditAgreement::class, ['record' => $w->otherAgreement->uuid])->callAction(RestoreAction::class);
    expect($w->otherAgreement->refresh()->trashed())->toBeFalse();
});

it('gives institution administrators a read-only view of the agreements linked to their institution', function (): void {
    $w = $this->world;
    $w->partnerAgreement->update(['institution_id' => $w->a->id, 'responsible_persons' => 'سري للمشرفين']);
    actingAs($w->admin['a']);

    Livewire::test(ListAgreements::class)
        ->assertCanSeeTableRecords([$w->partnerAgreement])
        ->assertCanNotSeeTableRecords([$w->otherAgreement, $w->primaryAgreement]);

    get(AgreementResource::getUrl('view', ['record' => $w->partnerAgreement->uuid]))
        ->assertOk()
        ->assertDontSee('سري للمشرفين');
    get(AgreementResource::getUrl('edit', ['record' => $w->partnerAgreement->uuid]))->assertForbidden();
    get(AgreementResource::getUrl('create'))->assertForbidden();

    Livewire::test(ViewAgreement::class, ['record' => $w->partnerAgreement->uuid])
        ->assertActionHidden('markPrimary');

    actingAs($w->admin['b']);
    get(AgreementResource::getUrl('view', ['record' => $w->partnerAgreement->uuid]))->assertNotFound();
});
