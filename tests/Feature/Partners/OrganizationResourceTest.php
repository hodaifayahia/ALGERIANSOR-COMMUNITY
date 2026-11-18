<?php

use App\Enums\OrganizationType;
use App\Enums\PartnerTier;
use App\Enums\Role;
use App\Filament\Admin\Resources\Organizations\OrganizationResource;
use App\Filament\Admin\Resources\Organizations\Pages\CreateOrganization;
use App\Filament\Admin\Resources\Organizations\Pages\EditOrganization;
use App\Filament\Admin\Resources\Organizations\Pages\ListOrganizations;
use App\Filament\Admin\Resources\Organizations\Pages\ViewOrganization;
use App\Filament\Admin\Resources\Organizations\RelationManagers\MembersRelationManager;
use App\Models\Organization;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * The admin resource of partner organisations (contract §7.3): CRUD for national administrators, read-only lists for
 * institution administrators, the national-only members relation manager, filters, soft deletion and restoration.
 */

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($this->admin);
});

/**
 * @return array<string, mixed>
 */
function organizationFormData(array $overrides = []): array
{
    return array_replace([
        'type' => OrganizationType::Ngo->value,
        'tier' => PartnerTier::Strategic->value,
        'sort_order' => 3,
        'is_active' => true,
        'is_public' => true,
        'partnership_started_at' => '2026-01-15',
        'name' => ['ar' => 'جمعية الواحة الخضراء', 'fr' => 'Association Oasis Verte', 'en' => 'Green Oasis Association'],
        'short_name' => ['ar' => 'الواحة الخضراء', 'fr' => null, 'en' => null],
        'description' => ['ar' => 'جمعية تعمل على حماية النخيل.', 'fr' => null, 'en' => null],
        'website' => 'https://oasis-verte.example.org',
        'email' => 'contact@oasis-verte.example.org',
        'phone' => '+33 1 23 45 67 89',
        'city' => 'Metlili',
        'social_links' => ['facebook' => 'https://facebook.com/oasisverte', 'instagram' => '', 'linkedin' => null, 'x' => '', 'youtube' => '', 'tiktok' => ''],
    ], $overrides);
}

it('creates an organisation with its translations, contact details and social links', function (): void {
    Livewire::test(CreateOrganization::class)
        ->fillForm(organizationFormData())
        ->call('create')
        ->assertHasNoFormErrors();

    $organization = Organization::query()->sole();

    expect($organization->getTranslations('name'))->toEqual([
        'ar' => 'جمعية الواحة الخضراء',
        'fr' => 'Association Oasis Verte',
        'en' => 'Green Oasis Association',
    ])
        ->and($organization->type)->toBe(OrganizationType::Ngo)
        ->and($organization->tier)->toBe(PartnerTier::Strategic)
        ->and($organization->is_public)->toBeTrue()
        ->and($organization->phone)->toBe('+33 1 23 45 67 89')
        ->and($organization->social_links)->toBe(['facebook' => 'https://facebook.com/oasisverte'])
        ->and($organization->slug)->toBe('association-oasis-verte')
        ->and($organization->partnership_started_at?->toDateString())->toBe('2026-01-15');
});

it('stores no social links when none is filled and accepts no tier', function (): void {
    Livewire::test(CreateOrganization::class)
        ->fillForm(organizationFormData(['tier' => null, 'social_links' => ['facebook' => '']]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Organization::query()->sole())
        ->social_links->toBeNull()
        ->tier->toBeNull();
});

it('validates names, links and phone numbers', function (): void {
    Livewire::test(CreateOrganization::class)
        ->fillForm(organizationFormData([
            'name' => ['ar' => '', 'fr' => 'Nom', 'en' => null],
            'website' => 'ftp://files.example.org',
            'phone' => 'not a phone',
            'social_links' => ['facebook' => 'http://facebook.com/insecure'],
        ]))
        ->call('create')
        ->assertHasFormErrors([
            'name.ar' => 'required',
            'website',
            'phone',
            'social_links.facebook',
        ]);

    expect(Organization::query()->count())->toBe(0);
});

it('updates an organisation and keeps its slug', function (): void {
    $organization = Organization::factory()->create();
    $slug = $organization->slug;

    Livewire::test(EditOrganization::class, ['record' => $organization->getRouteKey()])
        ->fillForm([
            'name' => ['ar' => 'مؤسسة الصحراء', 'fr' => 'Fondation du Sahara', 'en' => 'Sahara Foundation'],
            'type' => OrganizationType::Foundation->value,
            'social_links' => ['linkedin' => 'https://linkedin.com/company/sahara'],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $organization->refresh();

    expect($organization->getTranslation('name', 'fr'))->toBe('Fondation du Sahara')
        ->and($organization->type)->toBe(OrganizationType::Foundation)
        ->and($organization->social_links)->toBe(['linkedin' => 'https://linkedin.com/company/sahara'])
        ->and($organization->slug)->toBe($slug);
});

it('uploads a logo', function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $organization = Organization::factory()->create();

    Livewire::test(EditOrganization::class, ['record' => $organization->getRouteKey()])
        ->fillForm(['logo' => UploadedFile::fake()->image('logo.png', 300, 300)])
        ->call('save')
        ->assertHasNoFormErrors();

    $logo = $organization->refresh()->getFirstMedia(Organization::LOGO_COLLECTION);

    expect($logo)->not->toBeNull()
        ->and($logo?->disk)->toBe('local')
        ->and($logo?->conversions_disk)->toBe('public')
        ->and($organization->logoUrl())->not->toBeNull();
});

it('lists, filters and searches organisations', function (): void {
    $public = Organization::factory()->public()->tier(PartnerTier::Media)->create([
        'name' => ['ar' => 'إذاعة الواحات', 'fr' => 'Radio des Oasis', 'en' => 'Oases Radio'],
        'type' => OrganizationType::Media,
    ]);
    $hidden = Organization::factory()->create(['type' => OrganizationType::Company]);
    $inactive = Organization::factory()->inactive()->create(['type' => OrganizationType::Company]);

    Livewire::test(ListOrganizations::class)
        ->assertCanSeeTableRecords([$public, $hidden, $inactive])
        ->filterTable('is_public', true)
        ->assertCanSeeTableRecords([$public])
        ->assertCanNotSeeTableRecords([$hidden, $inactive])
        ->resetTableFilters()
        ->filterTable('is_active', false)
        ->assertCanSeeTableRecords([$inactive])
        ->assertCanNotSeeTableRecords([$public, $hidden])
        ->resetTableFilters()
        ->filterTable('tier', PartnerTier::Media->value)
        ->assertCanSeeTableRecords([$public])
        ->assertCanNotSeeTableRecords([$hidden])
        ->resetTableFilters()
        ->filterTable('type', OrganizationType::Company->value)
        ->assertCanSeeTableRecords([$hidden, $inactive])
        ->assertCanNotSeeTableRecords([$public])
        ->resetTableFilters()
        ->searchTable('الواحات')
        ->assertCanSeeTableRecords([$public])
        ->assertCanNotSeeTableRecords([$hidden]);
});

it('deletes, restores and erases an organisation', function (): void {
    $organization = Organization::factory()->create();

    Livewire::test(ViewOrganization::class, ['record' => $organization->getRouteKey()])
        ->callAction(DeleteAction::class);

    expect($organization->refresh()->trashed())->toBeTrue();

    Livewire::test(EditOrganization::class, ['record' => $organization->getRouteKey()])
        ->callAction(RestoreAction::class);

    expect($organization->refresh()->trashed())->toBeFalse();

    $organization->delete();

    Livewire::test(EditOrganization::class, ['record' => $organization->getRouteKey()])
        ->callAction(ForceDeleteAction::class);

    $this->assertModelMissing($organization);
});

it('lets institution administrators list and view organisations, read-only', function (): void {
    $organization = Organization::factory()->create();
    $this->actingAs(User::factory()->institutionAdmin()->withTwoFactor()->create());

    $this->get(OrganizationResource::getUrl('index', panel: 'admin'))->assertOk();
    $this->get(OrganizationResource::getUrl('view', ['record' => $organization], panel: 'admin'))->assertOk();
    $this->get(OrganizationResource::getUrl('edit', ['record' => $organization], panel: 'admin'))->assertForbidden();
    $this->get(OrganizationResource::getUrl('create', panel: 'admin'))->assertForbidden();

    Livewire::test(ViewOrganization::class, ['record' => $organization->getRouteKey()])
        ->assertActionHidden('edit')
        ->assertActionHidden(DeleteAction::class);
});

describe('members relation manager', function (): void {
    it('lists the partner accounts of the organisation, read-only', function (): void {
        $partner = createUser(Role::Partner, ['last_login_at' => null]);
        $organization = $partner->primaryOrganization();
        $otherPartner = createUser(Role::Partner);

        Livewire::test(MembersRelationManager::class, ['ownerRecord' => $organization, 'pageClass' => ViewOrganization::class])
            ->assertOk()
            ->assertCanSeeTableRecords([$partner])
            ->assertCanNotSeeTableRecords([$otherPartner])
            ->assertSee($partner->email)
            ->assertSee(__('partners.organizations.members.never_signed_in'));
    });

    it('is shown to national administrators only', function (): void {
        $organization = Organization::factory()->withOwner()->create();

        expect(MembersRelationManager::canViewForRecord($organization, ViewOrganization::class))->toBeTrue();

        $this->actingAs(User::factory()->institutionAdmin()->create());

        expect(MembersRelationManager::canViewForRecord($organization, ViewOrganization::class))->toBeFalse();
    });
});
