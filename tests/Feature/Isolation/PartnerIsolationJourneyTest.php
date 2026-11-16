<?php

use App\Filament\Admin\Resources\Organizations\OrganizationResource;
use App\Filament\Partner\Pages\OrganizationProfile;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Institutions\InstitutionMode;
use Livewire\Livewire;

/*
 * Partner isolation journey (contract §9.3, Integrator): a partner of organisation X works in the `/partner` panel
 * and never loads organisation Y, nor any institution's data, nor another panel.
 */

beforeEach(function (): void {
    $this->organizationX = Organization::factory()->create(['name' => ['ar' => 'تعاونية الواحة', 'fr' => 'Coopérative de l’Oasis', 'en' => 'Oasis Cooperative']]);
    $this->organizationY = Organization::factory()->create(['name' => ['ar' => 'جمعية القصر', 'fr' => 'Association du Ksar', 'en' => 'Ksar Association']]);

    $this->partnerX = User::factory()->partner($this->organizationX)->create(['locale' => 'fr']);
    $this->partnerY = User::factory()->partner($this->organizationY)->create(['locale' => 'fr']);
});

it('keeps a partner inside its own organisation from the dashboard to the profile', function (): void {
    $this->actingAs($this->partnerX);

    // Partners are in closed mode: no institution's rows are visible to them.
    expect(CurrentInstitution::instance()->mode())->toBe(InstitutionMode::Closed)
        ->and(Faculty::query()->count())->toBe(0);

    $this->get('/partner')
        ->assertOk()
        ->assertSeeText('Coopérative de l’Oasis')
        ->assertDontSeeText('Association du Ksar');

    $this->get(OrganizationProfile::getUrl(panel: 'partner'))
        ->assertOk()
        ->assertDontSee('Association du Ksar');

    // The policy refuses organisation Y; the admin resource is out of reach.
    expect($this->partnerX->can('view', $this->organizationY))->toBeFalse()
        ->and($this->partnerX->can('update', $this->organizationY))->toBeFalse()
        ->and($this->partnerX->can('view', $this->organizationX))->toBeTrue();

    $this->get(OrganizationResource::getUrl('view', ['record' => $this->organizationY], panel: 'admin'))
        ->assertRedirect(url('/partner'));

    // Forged Livewire state cannot point the profile page at organisation Y.
    Livewire::test(OrganizationProfile::class)
        ->set('data.id', $this->organizationY->id)
        ->fillForm(['name' => ['ar' => 'اسم مزوّر']])
        ->call('save');

    expect($this->organizationY->refresh()->getTranslation('name', 'ar'))->toBe('جمعية القصر')
        ->and($this->organizationX->refresh()->getTranslation('name', 'ar'))->toBe('اسم مزوّر');
});

it('gives each partner its own organisation only', function (): void {
    $this->actingAs($this->partnerY);

    $this->get('/partner')
        ->assertOk()
        ->assertSeeText('Association du Ksar')
        ->assertDontSeeText('Coopérative de l’Oasis');

    expect($this->partnerY->primaryOrganization()?->is($this->organizationY))->toBeTrue()
        ->and($this->partnerY->can('view', $this->organizationX))->toBeFalse();
});

it('closes the panel when the partner\'s organisation is deactivated, without opening another', function (): void {
    $this->organizationX->forceFill(['is_active' => false])->save();

    $this->actingAs($this->partnerX);

    $this->get('/partner')->assertForbidden();
    $this->get('/admin')->assertRedirect(url('/partner'));
    $this->get('/student')->assertRedirect(url('/partner'));
});
