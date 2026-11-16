<?php

use App\Filament\Admin\Pages\Settings\ManageRegistrationSettings;
use App\Models\User;
use App\Settings\RegistrationSettings;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

it('saves the allowed domains in lowercase, without @ and once each', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageRegistrationSettings::class)
        ->fillForm([
            'restrict_email_domains' => true,
            'allowed_email_domains' => ['Univ-Ghardaia.DZ', '@etu.univ-ghardaia.dz', ' univ-ghardaia.dz ', 'ENS.univ-ghardaia.edu.dz'],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(RegistrationSettings::class)->refresh();

    expect($settings->restrict_email_domains)->toBeTrue()
        ->and($settings->allowed_email_domains)->toBe(['univ-ghardaia.dz', 'etu.univ-ghardaia.dz', 'ens.univ-ghardaia.edu.dz'])
        ->and($settings->allowsEmail('nadia.bensalem@ETU.univ-ghardaia.dz'))->toBeTrue()
        ->and($settings->allowsEmail('nadia.bensalem@gmail.com'))->toBeFalse();
});

it('rejects values that are not domain names', function (string $value): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    $component = Livewire::test(ManageRegistrationSettings::class)
        ->fillForm(['allowed_email_domains' => ['univ-ghardaia.dz', $value]])
        ->call('save')
        ->assertHasFormErrors(['allowed_email_domains.1']);

    expect($component->errors()->first('data.allowed_email_domains.1'))->toBe(__('settings.registration.validation.domain', ['domain' => $value]))
        ->and(app(RegistrationSettings::class)->refresh()->allowed_email_domains)->toBe(['univ-ghardaia.dz', 'univ-ghardaia.edu.dz']);
})->with([
    'words' => ['not a domain'],
    'no dot' => ['localhost'],
    'leading hyphen' => ['-ghardaia.dz'],
    'underscore' => ['univ_ghardaia.dz'],
    'e-mail address' => ['nadia@univ-ghardaia.dz'],
    'URL' => ['https://univ-ghardaia.dz'],
]);

it('requires a domain while sign-ups are limited to domains', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    $component = Livewire::test(ManageRegistrationSettings::class)
        ->fillForm(['restrict_email_domains' => true, 'allowed_email_domains' => []])
        ->call('save')
        ->assertHasFormErrors(['allowed_email_domains' => 'required']);

    expect($component->errors()->first('data.allowed_email_domains'))->toBe(__('settings.registration.validation.domains_required'))
        ->and(app(RegistrationSettings::class)->refresh()->restrict_email_domains)->toBeFalse();
});

it('accepts an empty domain list while sign-ups are not limited', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageRegistrationSettings::class)
        ->fillForm(['restrict_email_domains' => false, 'allowed_email_domains' => []])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(RegistrationSettings::class)->refresh()->allowed_email_domains)->toBe([]);
});

it('saves whether registration is open and which accounts need approval', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageRegistrationSettings::class)
        ->fillForm([
            'registration_open' => false,
            'teachers_require_approval' => false,
            'staff_require_approval' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(RegistrationSettings::class)->refresh();

    expect($settings->registration_open)->toBeFalse()
        ->and($settings->teachers_require_approval)->toBeFalse()
        ->and($settings->staff_require_approval)->toBeTrue();
});
