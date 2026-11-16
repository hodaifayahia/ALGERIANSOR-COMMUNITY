<?php

use App\Filament\Admin\Pages\Settings\ManageRegistrationSettings;
use App\Models\Department;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;
use Tests\Feature\Integration\Support\Journey;

/*
 * Cross-module: the registration rules drive the public registration form and its validation. The e-mail domain
 * whitelist belongs to the institution (ADR-043); the platform-wide switch an administrator saves on the settings
 * page closes the registration everywhere.
 */

beforeEach(function (): void {
    $this->department = Department::factory()->create();

    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    Filament::setCurrentPanel('admin');
});

it('enforces on /register the e-mail domains an institution restricts registration to', function (): void {
    Notification::fake();

    primaryInstitution()->update(['restrict_email_domains' => true, 'email_domains' => ['univ-ghardaia.edu.dz']]);

    Journey::signOut();

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('institutions.0.restricted', true)
            ->where('institutions.0.email_domains', ['univ-ghardaia.edu.dz']));

    foreach (['amina.benaissa@gmail.com', 'amina.benaissa@univ-ghardaia.dz'] as $refusedEmail) {
        $this->from(route('register'))
            ->post(route('register.store'), Journey::registration($this->department, ['email' => $refusedEmail]))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email' => __('account.register.validation.email_domain', [
                'institution' => primaryInstitution()->name,
                'domains' => '@univ-ghardaia.edu.dz',
            ])]);
    }

    $this->assertGuest();
    expect(User::query()->whereIn('email', ['amina.benaissa@gmail.com', 'amina.benaissa@univ-ghardaia.dz'])->exists())->toBeFalse();

    $this->post(route('register.store'), Journey::registration($this->department, ['email' => 'Amina.Benaissa@Univ-Ghardaia.edu.dz']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('verification.notice'));

    expect(User::query()->where('email', 'amina.benaissa@univ-ghardaia.edu.dz')->exists())->toBeTrue();
});

it('closes the registration form when an administrator closes registration', function (): void {
    Livewire::test(ManageRegistrationSettings::class)
        ->fillForm(['registration_open' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    Journey::signOut();

    $this->get(route('login'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('canRegister', false));

    $this->get(route('register'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('registration.open', false)
            ->where('institutions', [])
            ->where('faculties', []));

    $this->post(route('register.store'), Journey::registration($this->department))
        ->assertSessionHasErrors(['registration' => __('account.register.closed')]);

    expect(User::query()->where('email', 'amina.benaissa@univ-ghardaia.dz')->exists())->toBeFalse();
});
