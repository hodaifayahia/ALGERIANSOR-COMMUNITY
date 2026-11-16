<?php

use App\Filament\Admin\Pages\Settings\ManageRegistrationSettings;
use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use App\Models\User;
use App\Settings\RegistrationSettings;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
 * The registration settings page keeps only the platform-wide switch (ADR-043): the rules themselves are set per
 * institution, which the page explains with a link to the institutions resource.
 */

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

it('saves whether registration is open on the whole platform', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageRegistrationSettings::class)
        ->assertFormSet(['registration_open' => true])
        ->fillForm(['registration_open' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(RegistrationSettings::class)->refresh()->registration_open)->toBeFalse();
});

it('only offers the platform-wide switch and links to the rules of the institutions', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageRegistrationSettings::class)
        ->assertFormFieldExists('registration_open')
        ->assertFormFieldDoesNotExist('restrict_email_domains')
        ->assertFormFieldDoesNotExist('allowed_email_domains')
        ->assertFormFieldDoesNotExist('teachers_require_approval')
        ->assertFormFieldDoesNotExist('staff_require_approval')
        ->assertSeeText(__('settings.registration.sections.institutions.heading'))
        ->assertSee(InstitutionResource::getUrl(), escape: false)
        ->assertSeeText(__('settings.registration.actions.manage_institutions'));
});
