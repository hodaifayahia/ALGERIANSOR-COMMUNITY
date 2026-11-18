<?php

namespace Tests\Feature\Institutions;

use App\Enums\Role;
use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use App\Filament\Admin\Resources\Institutions\Pages\CreateInstitution;
use App\Filament\Admin\Resources\Institutions\Pages\EditInstitution;
use App\Filament\Admin\Resources\Institutions\Pages\ListInstitutions;
use App\Filament\Admin\Resources\Institutions\Pages\ViewInstitution;
use App\Models\Cause;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\GlobalSearch\GlobalSearchResult;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * A second institution with a recognisable code, names and domain.
 *
 * @param  array<string, mixed>  $attributes
 */
function betaInstitution(array $attributes = []): Institution
{
    return createInstitution([
        'code' => 'UBETA',
        'name' => ['ar' => 'جامعة بيتا', 'fr' => 'Université Bêta', 'en' => 'Beta University'],
        'email_domains' => ['univ-beta.dz'],
        ...$attributes,
    ]);
}

describe('national administrator', function (): void {
    beforeEach(function (): void {
        $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    });

    it('lists every institution with its members and faculties', function (): void {
        $primary = primaryInstitution();
        $beta = betaInstitution();
        $faculty = Faculty::factory()->forInstitution($beta)->create();
        Faculty::factory()->forInstitution($beta)->create();
        User::factory()->student(['faculty_id' => $faculty->id, 'department_id' => null])->forInstitution($beta)->count(3)->create();

        Livewire::test(ListInstitutions::class)
            ->assertCanSeeTableRecords([$primary, $beta])
            ->assertTableColumnStateSet('faculties_count', 2, $beta)
            ->assertTableColumnStateSet('users_count', 3, $beta);
    });

    it('keeps listing every institution while viewing one of them', function (): void {
        $primary = primaryInstitution();
        $beta = betaInstitution();
        User::factory()->student()->count(2)->create();

        CurrentInstitution::instance()->viewAs($beta->id);

        Livewire::test(ListInstitutions::class)
            ->assertCanSeeTableRecords([$primary, $beta])
            ->assertTableColumnStateSet('users_count', 2, $primary);
    });

    it('creates an institution with normalised code and e-mail domains', function (): void {
        Livewire::test(CreateInstitution::class)
            ->fillForm([
                'code' => 'ugamma',
                'sort_order' => 3,
                'is_active' => true,
                'name' => ['ar' => 'جامعة غاما', 'fr' => 'Université Gamma', 'en' => 'Gamma University'],
                'short_name' => ['ar' => 'غاما', 'fr' => null, 'en' => null],
                'city' => ['ar' => 'الأغواط', 'fr' => 'Laghouat', 'en' => 'Laghouat'],
                'website' => 'https://univ-gamma.example',
                'email_domains' => ['Univ-Gamma.DZ', 'etu.univ-gamma.dz', 'univ-gamma.dz'],
                'restrict_email_domains' => true,
                'registration_open' => false,
                'teachers_require_approval' => false,
                'staff_require_approval' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $institution = Institution::query()->where('code', 'UGAMMA')->sole();

        expect($institution->getTranslations('name'))->toEqual(['ar' => 'جامعة غاما', 'fr' => 'Université Gamma', 'en' => 'Gamma University'])
            ->and($institution->getTranslations('short_name'))->toBe(['ar' => 'غاما'])
            ->and($institution->slug)->toBe('universite-gamma')
            ->and($institution->email_domains)->toBe(['univ-gamma.dz', 'etu.univ-gamma.dz'])
            ->and($institution->restrict_email_domains)->toBeTrue()
            ->and($institution->registration_open)->toBeFalse()
            ->and($institution->teachers_require_approval)->toBeFalse()
            ->and($institution->staff_require_approval)->toBeTrue()
            ->and($institution->sort_order)->toBe(3);
    });

    it('requires the Arabic name and a code unique in any letter case', function (): void {
        betaInstitution();

        Livewire::test(CreateInstitution::class)
            ->fillForm([
                'code' => 'ubeta',
                'name' => ['ar' => null, 'fr' => 'Université', 'en' => null],
            ])
            ->call('create')
            ->assertHasFormErrors(['code', 'name.ar' => 'required']);

        Livewire::test(CreateInstitution::class)
            ->fillForm([
                'code' => 'U BETA!',
                'name' => ['ar' => 'جامعة', 'fr' => null, 'en' => null],
            ])
            ->call('create')
            ->assertHasFormErrors(['code']);
    });

    it('rejects an e-mail domain claimed by another institution, whatever its case', function (string $domain): void {
        betaInstitution();

        Livewire::test(CreateInstitution::class)
            ->fillForm([
                'code' => 'UDELTA',
                'name' => ['ar' => 'جامعة دلتا', 'fr' => null, 'en' => null],
                'email_domains' => ['univ-delta.dz', $domain],
            ])
            ->call('create')
            ->assertHasFormErrors(['email_domains']);

        expect(Institution::query()->where('code', 'UDELTA')->exists())->toBeFalse();
    })->with(['univ-beta.dz', 'UNIV-BETA.DZ', 'Univ-Beta.Dz']);

    it('rejects e-mail domains that are not bare domains', function (string $domain): void {
        Livewire::test(CreateInstitution::class)
            ->fillForm([
                'code' => 'UDELTA',
                'name' => ['ar' => 'جامعة دلتا', 'fr' => null, 'en' => null],
                'email_domains' => [$domain],
            ])
            ->call('create')
            ->assertHasFormErrors(['email_domains']);
    })->with(['@univ-delta.dz', '*.univ-delta.dz', 'univ-delta', 'user@univ-delta.dz', 'univ delta.dz', '-univ.dz']);

    it('lets an institution keep its own domains and reuse a released one', function (): void {
        $beta = betaInstitution();

        Livewire::test(EditInstitution::class, ['record' => $beta->getRouteKey()])
            ->fillForm(['email_domains' => ['univ-beta.dz', 'univ-ghardaia.edu.dz']])
            ->call('save')
            ->assertHasFormErrors(['email_domains']);

        Livewire::test(EditInstitution::class, ['record' => $beta->getRouteKey()])
            ->fillForm(['email_domains' => ['UNIV-BETA.DZ', 'etu.univ-beta.dz']])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($beta->refresh()->email_domains)->toBe(['univ-beta.dz', 'etu.univ-beta.dz']);
    });

    it('requires a domain while sign-ups are limited to the e-mail domains', function (): void {
        $beta = betaInstitution();

        Livewire::test(CreateInstitution::class)
            ->fillForm([
                'code' => 'UDELTA',
                'name' => ['ar' => 'جامعة دلتا', 'fr' => null, 'en' => null],
                'email_domains' => [],
                'restrict_email_domains' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['email_domains' => 'required']);

        Livewire::test(EditInstitution::class, ['record' => $beta->getRouteKey()])
            ->fillForm(['email_domains' => [], 'restrict_email_domains' => true])
            ->call('save')
            ->assertHasFormErrors(['email_domains' => 'required']);

        expect(Institution::query()->where('code', 'UDELTA')->exists())->toBeFalse()
            ->and($beta->refresh()->restrict_email_domains)->toBeFalse()
            ->and($beta->email_domains)->toBe(['univ-beta.dz']);

        Livewire::test(EditInstitution::class, ['record' => $beta->getRouteKey()])
            ->fillForm(['email_domains' => [], 'restrict_email_domains' => false])
            ->call('save')
            ->assertHasNoFormErrors();
    });

    it('edits the national-only settings of any institution', function (): void {
        $beta = betaInstitution();

        Livewire::test(EditInstitution::class, ['record' => $beta->getRouteKey()])
            ->fillForm([
                'code' => 'UBETA2',
                'sort_order' => 9,
                'is_active' => false,
                'restrict_email_domains' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $beta->refresh();

        expect($beta->code)->toBe('UBETA2')
            ->and($beta->sort_order)->toBe(9)
            ->and($beta->is_active)->toBeFalse()
            ->and($beta->restrict_email_domains)->toBeTrue();
    });

    it('uploads a logo whose original stays private', function (): void {
        Storage::fake('local');
        Storage::fake('public');
        $beta = betaInstitution();

        Livewire::test(EditInstitution::class, ['record' => $beta->getRouteKey()])
            ->fillForm(['logo' => UploadedFile::fake()->image('logo.png', 300, 300)])
            ->call('save')
            ->assertHasNoFormErrors();

        $logo = $beta->refresh()->getFirstMedia(Institution::LOGO_COLLECTION);

        expect($logo)->not->toBeNull()
            ->and($logo?->disk)->toBe('local')
            ->and($beta->logoUrl())->toContain('/storage/');
    });

    it('refuses a logo that is not a JPEG, PNG or WebP image', function (): void {
        Storage::fake('local');
        Storage::fake('public');
        $beta = betaInstitution();

        Livewire::test(EditInstitution::class, ['record' => $beta->getRouteKey()])
            ->fillForm(['logo' => UploadedFile::fake()->create('logo.svg', 4, 'image/svg+xml')])
            ->call('save')
            ->assertHasFormErrors(['logo']);
    });

    it('deletes an empty institution but never the primary one or one with dependents', function (): void {
        $primary = primaryInstitution();
        $withFaculty = betaInstitution();
        Faculty::factory()->forInstitution($withFaculty)->create();
        $withMember = createInstitution();
        User::factory()->student()->forInstitution($withMember)->create();
        $empty = createInstitution();

        Livewire::test(ListInstitutions::class)
            ->assertActionDisabled(TestAction::make('delete')->table($primary))
            ->assertActionDisabled(TestAction::make('delete')->table($withFaculty))
            ->assertActionDisabled(TestAction::make('delete')->table($withMember))
            ->callAction(TestAction::make('delete')->table($empty));

        $this->assertModelExists($primary);
        $this->assertModelExists($withFaculty);
        $this->assertModelExists($withMember);
        $this->assertModelMissing($empty);
    });

    it('does not offer to delete an institution whose only dependent is a local cause', function (): void {
        $withLocalCause = betaInstitution();
        $cause = Cause::factory()->forInstitution($withLocalCause)->create();

        Livewire::test(ListInstitutions::class)
            ->assertActionDisabled(TestAction::make('delete')->table($withLocalCause))
            ->callAction(TestAction::make('delete')->table($withLocalCause));

        $this->assertModelExists($withLocalCause);
        $this->assertModelExists($cause);
    });

    it('explains why the primary institution cannot be deleted', function (): void {
        Livewire::test(ViewInstitution::class, ['record' => primaryInstitution()->getRouteKey()])
            ->assertActionDisabled(DeleteAction::class)
            ->assertSeeText(__('institutions.fields.primary'));
    });

    it('finds institutions in the global search by code and by name in every language', function (): void {
        betaInstitution();

        $titles = fn (string $search): array => InstitutionResource::getGlobalSearchResults($search)
            ->map(fn (GlobalSearchResult $result): string => (string) $result->title)
            ->values()
            ->all();

        app()->setLocale('fr');

        expect($titles('ubeta'))->toBe(['Université Bêta'])
            ->and($titles('بيتا'))->toBe(['Université Bêta'])
            ->and($titles('beta university'))->toBe(['Université Bêta'])
            ->and($titles('gharda'))->toBe([primaryInstitution()->name]);
    });

    it('renders the list, view, create and edit pages', function (): void {
        $beta = betaInstitution();

        $this->get(InstitutionResource::getUrl('index'))->assertOk()->assertSee('UBETA');
        $this->get(InstitutionResource::getUrl('create'))->assertOk();
        $this->get(InstitutionResource::getUrl('view', ['record' => $beta]))->assertOk()->assertSee('univ-beta.dz');
        $this->get(InstitutionResource::getUrl('edit', ['record' => $beta]))->assertOk();
    });
});

describe('institution administrator', function (): void {
    beforeEach(function (): void {
        $this->institutionAdmin = User::factory()->institutionAdmin()->withTwoFactor()->create();
        $this->actingAs($this->institutionAdmin);
    });

    it('sees only its own institution', function (): void {
        $beta = betaInstitution();

        Livewire::test(ListInstitutions::class)
            ->assertCanSeeTableRecords([primaryInstitution()])
            ->assertCanNotSeeTableRecords([$beta])
            ->assertActionHidden('create');
    });

    it('cannot open another institution or create one', function (): void {
        $beta = betaInstitution();

        $this->get(InstitutionResource::getUrl('view', ['record' => $beta]))->assertNotFound();
        $this->get(InstitutionResource::getUrl('edit', ['record' => $beta]))->assertNotFound();
        $this->get(InstitutionResource::getUrl('create'))->assertForbidden();
        $this->get(InstitutionResource::getUrl('view', ['record' => primaryInstitution()]))->assertOk();
    });

    it('edits the registration switches of its institution', function (): void {
        $primary = primaryInstitution();

        Livewire::test(EditInstitution::class, ['record' => $primary->getRouteKey()])
            ->assertFormFieldDisabled('code')
            ->assertFormFieldDisabled('email_domains')
            ->assertFormFieldDisabled('restrict_email_domains')
            ->assertFormFieldDisabled('is_active')
            ->assertFormFieldDisabled('sort_order')
            ->assertFormFieldEnabled('registration_open')
            ->fillForm([
                'registration_open' => false,
                'teachers_require_approval' => false,
                'staff_require_approval' => true,
                'website' => 'https://www.univ-ghardaia.dz',
                'city' => ['ar' => 'غرداية', 'fr' => 'Ghardaïa', 'en' => 'Ghardaia'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $primary->refresh();

        expect($primary->registration_open)->toBeFalse()
            ->and($primary->teachers_require_approval)->toBeFalse()
            ->and($primary->staff_require_approval)->toBeTrue()
            ->and($primary->website)->toBe('https://www.univ-ghardaia.dz')
            ->and($primary->getTranslation('city', 'en'))->toBe('Ghardaia');
    });

    it('cannot change the national-only settings through forged Livewire state', function (): void {
        $primary = primaryInstitution();
        $before = $primary->only(['code', 'email_domains', 'restrict_email_domains', 'is_active', 'sort_order']);

        Livewire::test(EditInstitution::class, ['record' => $primary->getRouteKey()])
            ->set('data.code', 'HIJACKED')
            ->set('data.email_domains', ['hijacked.example'])
            ->set('data.restrict_email_domains', ! $before['restrict_email_domains'])
            ->set('data.is_active', false)
            ->set('data.sort_order', 99)
            ->call('save');

        expect($primary->refresh()->only(array_keys($before)))->toBe($before);
    });

    it('never sees the delete action', function (): void {
        Livewire::test(ViewInstitution::class, ['record' => primaryInstitution()->getRouteKey()])
            ->assertActionHidden(DeleteAction::class);

        Livewire::test(ListInstitutions::class)
            ->assertActionHidden(TestAction::make('delete')->table(primaryInstitution()));
    });

    it('finds only its own institution in the global search', function (): void {
        betaInstitution();

        expect(InstitutionResource::getGlobalSearchResults('ubeta'))->toBeEmpty()
            ->and(InstitutionResource::getGlobalSearchResults('UGHARDAIA'))->toHaveCount(1);
    });
});

it('keeps the institutions out of reach of teachers and partners', function (Role $role): void {
    $this->actingAs(createUser($role));

    expect(InstitutionResource::canViewAny())->toBeFalse()
        ->and(InstitutionResource::getGlobalSearchResults('UGHARDAIA'))->toBeEmpty();
})->with([Role::Teacher, Role::Student, Role::Partner, Role::MediaCell]);
