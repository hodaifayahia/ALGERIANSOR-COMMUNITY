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
 * Cross-module: the registration settings an administrator saves (B5) drive the public registration form and
 * its validation (B2): e-mail domain whitelist and closing the registration.
 */

beforeEach(function (): void {
    $this->department = Department::factory()->create();

    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    Filament::setCurrentPanel('admin');
});

it('enforces on /register the e-mail domains an administrator restricts registration to', function (): void {
    Notification::fake();

    Livewire::test(ManageRegistrationSettings::class)
        ->fillForm(['restrict_email_domains' => true, 'allowed_email_domains' => ['univ-ghardaia.edu.dz']])
        ->call('save')
        ->assertHasNoFormErrors();

    Journey::signOut();

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('registration.restrict_email_domains', true)
            ->where('registration.allowed_email_domains', ['univ-ghardaia.edu.dz']));

    foreach (['amina.benaissa@gmail.com', 'amina.benaissa@univ-ghardaia.dz'] as $refusedEmail) {
        $this->from(route('register'))
            ->post(route('register.store'), Journey::registration($this->department, ['email' => $refusedEmail]))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email' => __('account.register.validation.email_domain', ['domains' => '@univ-ghardaia.edu.dz'])]);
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

    $this->post(route('register.store'), Journey::registration($this->department))
        ->assertSessionHasErrors(['registration' => __('account.register.closed')]);

    expect(User::query()->where('email', 'amina.benaissa@univ-ghardaia.dz')->exists())->toBeFalse();
});
