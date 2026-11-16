<?php

use App\Enums\OrganizationType;
use App\Enums\PartnerTier;
use App\Enums\Role;
use App\Filament\Partner\Pages\Dashboard;
use App\Filament\Partner\Pages\OrganizationProfile;
use App\Filament\Partner\Widgets\OrganizationCompleteness;
use App\Filament\Partner\Widgets\PartnerWelcome;
use App\Models\Organization;
use App\Models\User;
use Livewire\Livewire;

/*
 * The `/partner` panel (contract §7.3): dashboard ("Welcome, {organisation}", organisation at a glance, profile
 * completeness, "coming next"), the organisation profile page that edits the partner's own organisation only, and
 * the panel fence (partners reach no other panel; an inactive or deleted organisation closes the panel).
 */

function partnerWithOrganization(array $organization = []): User
{
    $record = Organization::factory()->create($organization);

    return User::factory()->partner($record)->create()->load(['roles', 'organizations']);
}

describe('dashboard', function (): void {
    it('welcomes the partner with the organisation at a glance', function (): void {
        $partner = partnerWithOrganization([
            'name' => ['ar' => 'تعاونية الواحة', 'fr' => 'Coopérative de l’Oasis', 'en' => 'Oasis Cooperative'],
            'type' => OrganizationType::Cooperative,
            'tier' => PartnerTier::Strategic,
            'is_public' => false,
        ]);

        $this->actingAs($partner)
            ->get('/partner')
            ->assertOk()
            ->assertSee(__('partners.dashboard.title', ['organization' => 'تعاونية الواحة']))
            ->assertSee(PartnerTier::Strategic->getLabel())
            ->assertSee(__('partners.dashboard.welcome.public_no'))
            ->assertSee(__('partners.dashboard.completeness.heading'))
            ->assertSee(__('partners.dashboard.coming_next.heading'))
            ->assertSee(__('partners.dashboard.coming_next.items.opportunities.title'));
    });

    it('lists exactly the partner widgets', function (): void {
        $this->actingAs(partnerWithOrganization());

        expect((new Dashboard)->getWidgets())->toBe([PartnerWelcome::class, OrganizationCompleteness::class])
            ->and(PartnerWelcome::canView())->toBeTrue()
            ->and(OrganizationCompleteness::canView())->toBeTrue();
    });

    it('measures the completeness of the organisation profile', function (): void {
        $organization = Organization::factory()->create([
            'website' => 'https://example.org',
            'email' => null,
            'description' => ['fr' => 'Une description en français seulement.'],
        ]);

        $checklist = OrganizationCompleteness::checklist($organization);

        expect($checklist['total'])->toBe(4)
            ->and($checklist['completed'])->toBe(1)
            ->and($checklist['percentage'])->toBe(25)
            ->and(array_column($checklist['items'], 'done'))->toBe([false, false, true, false]);

        $organization->forceFill(['email' => 'contact@example.org', 'description' => ['ar' => 'وصف الجهة.']])->save();

        expect(OrganizationCompleteness::checklist($organization->refresh())['completed'])->toBe(3);
    });

    it('shows the partner widgets to partners only', function (): void {
        $this->actingAs(createUser(Role::Student));

        expect(PartnerWelcome::canView())->toBeFalse()
            ->and(OrganizationCompleteness::canView())->toBeFalse();
    });
});

describe('panel fence', function (): void {
    it('keeps partners out of the other panels', function (string $path): void {
        $this->actingAs(partnerWithOrganization())
            ->get($path)
            ->assertRedirect('/partner');
    })->with(['/admin', '/teacher', '/student']);

    it('closes the panel when the organisation is inactive or deleted', function (string $state): void {
        $partner = partnerWithOrganization($state === 'inactive' ? ['is_active' => false] : []);

        if ($state === 'deleted') {
            $partner->organizations()->firstOrFail()->delete();
            $partner->unsetRelation('organizations');
        }

        $this->actingAs($partner)->get('/partner')->assertForbidden();
    })->with(['inactive', 'deleted']);

    it('keeps other members out of the partner panel', function (): void {
        $this->actingAs(createUser(Role::Student))
            ->get('/partner')
            ->assertRedirect('/student');
    });
});

describe('organisation profile', function (): void {
    it('renders the profile page of the partner’s organisation', function (): void {
        $partner = partnerWithOrganization(['name' => ['ar' => 'جمعية القصر', 'fr' => 'Association du Ksar']]);

        $this->actingAs($partner)
            ->get(OrganizationProfile::getUrl(panel: 'partner'))
            ->assertOk()
            ->assertSee(__('partners.profile.title'))
            ->assertSee(__('partners.profile.sections.status'))
            ->assertSee(__('partners.organizations.sections.social'));
    });

    it('lets the partner edit its own organisation', function (): void {
        $partner = partnerWithOrganization();
        $organization = $partner->primaryOrganization();
        $this->actingAs($partner);

        Livewire::test(OrganizationProfile::class)
            ->assertSchemaStateSet(['name.ar' => $organization?->getTranslation('name', 'ar')])
            ->fillForm([
                'name' => ['ar' => 'مؤسسة النخلة', 'fr' => 'Fondation du Palmier', 'en' => 'Palm Foundation'],
                'description' => ['ar' => 'مؤسسة تدعم المبادرات البيئية في الواحات.', 'fr' => null, 'en' => null],
                'website' => 'https://palmier.example.org',
                'email' => 'contact@palmier.example.org',
                'phone' => '029 88 00 00',
                'city' => 'Ghardaïa',
                'social_links' => ['instagram' => 'https://instagram.com/palmier', 'facebook' => ''],
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified(__('partners.profile.saved'));

        $organization?->refresh();

        expect($organization?->getTranslation('name', 'fr'))->toBe('Fondation du Palmier')
            ->and($organization?->getTranslation('description', 'ar'))->toBe('مؤسسة تدعم المبادرات البيئية في الواحات.')
            ->and($organization?->website)->toBe('https://palmier.example.org')
            ->and($organization?->phone)->toBe('029 88 00 00')
            ->and($organization?->social_links)->toBe(['instagram' => 'https://instagram.com/palmier']);
    });

    it('validates the profile', function (): void {
        $this->actingAs(partnerWithOrganization());

        Livewire::test(OrganizationProfile::class)
            ->fillForm([
                'name' => ['ar' => ''],
                'website' => 'javascript:alert(1)',
                'social_links' => ['youtube' => 'http://youtube.com/insecure'],
            ])
            ->call('save')
            ->assertHasFormErrors(['name.ar' => 'required', 'website', 'social_links.youtube']);
    });

    it('cannot change the read-only fields through forged Livewire state', function (): void {
        $partner = partnerWithOrganization(['is_public' => false, 'is_active' => true, 'tier' => null, 'type' => OrganizationType::Company, 'sort_order' => 4]);
        $organization = $partner->primaryOrganization();
        $this->actingAs($partner);

        Livewire::test(OrganizationProfile::class)
            ->set('data.is_public', true)
            ->set('data.is_active', false)
            ->set('data.tier', PartnerTier::Strategic->value)
            ->set('data.type', OrganizationType::Ngo->value)
            ->set('data.sort_order', 0)
            ->set('data.partnership_started_at', '2000-01-01')
            ->call('save')
            ->assertHasNoFormErrors();

        $organization?->refresh();

        expect($organization?->is_public)->toBeFalse()
            ->and($organization?->is_active)->toBeTrue()
            ->and($organization?->tier)->toBeNull()
            ->and($organization?->type)->toBe(OrganizationType::Company)
            ->and($organization?->sort_order)->toBe(4);
    });

    it('never edits another organisation', function (): void {
        $partner = partnerWithOrganization();
        $other = Organization::factory()->create(['name' => ['ar' => 'جهة أخرى']]);
        $this->actingAs($partner);

        Livewire::test(OrganizationProfile::class)
            ->set('data.id', $other->id)
            ->fillForm(['name' => ['ar' => 'اسم جديد']])
            ->call('save');

        expect($other->refresh()->getTranslation('name', 'ar'))->toBe('جهة أخرى')
            ->and($partner->primaryOrganization()?->refresh()->getTranslation('name', 'ar'))->toBe('اسم جديد');
    });

    it('is reachable by partners only', function (): void {
        $this->actingAs(createUser(Role::Student));

        expect(OrganizationProfile::canAccess())->toBeFalse();

        $this->actingAs(partnerWithOrganization());

        expect(OrganizationProfile::canAccess())->toBeTrue();
    });
});
