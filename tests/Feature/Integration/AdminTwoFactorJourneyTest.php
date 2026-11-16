<?php

use App\Enums\Role;
use App\Filament\Shared\Pages\Security;
use Filament\Facades\Filament;
use Illuminate\Support\Sleep;
use Livewire\Livewire;
use Tests\Feature\Integration\Support\Journey;

/*
 * Cross-module journey of an administrator without two-factor authentication: sign-in (B2) → the admin
 * panel only opens the Security page (Core, EnsureTwoFactorIsConfigured) → set-up with Fortify's actions on
 * the Security page (B2) → the dashboard opens (B4), and the next sign-in asks for the second factor (B2).
 */

it('makes an administrator set up two-factor authentication before using the admin panel', function (): void {
    Sleep::fake();
    $admin = createUser(Role::Admin, ['email' => 'nadia.admin@univ-ghardaia.dz']);

    $this->post(route('login.store'), ['email' => 'nadia.admin@univ-ghardaia.dz', 'password' => 'password'])
        ->assertRedirect(url('/admin'));

    // Every admin page leads to the Security page, which explains why.
    foreach (['/admin', '/admin/users', '/admin/settings/general', '/admin/profile'] as $path) {
        $this->get($path)->assertRedirect(Security::getUrl(panel: 'admin'));
    }

    $this->get(Security::getUrl(panel: 'admin'))
        ->assertOk()
        ->assertSee(__('account.security.two_factor.required.heading'))
        ->assertSee(__('account.security.two_factor.state.disabled'));

    // Set-up: password, then the code of the authenticator app.
    Filament::setCurrentPanel('admin');

    Livewire::test(Security::class)
        ->callAction('enableTwoFactor', data: ['password' => 'password'])
        ->assertHasNoFormErrors()
        ->callAction('confirmTwoFactor', data: ['code' => Journey::totp($admin->refresh())])
        ->assertHasNoFormErrors();

    expect($admin->refresh()->two_factor_confirmed_at)->not->toBeNull()
        ->and($admin->recoveryCodes())->toHaveCount(8);

    $this->get('/admin')
        ->assertOk()
        ->assertSee(__('navigation.pages.admin_dashboard'));

    // From now on, signing in asks for the second factor before opening the panel.
    $this->post(route('logout'));
    $this->assertGuest();

    $this->post(route('login.store'), ['email' => 'nadia.admin@univ-ghardaia.dz', 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));
    $this->assertGuest();

    $this->post(route('two-factor.login.store'), ['recovery_code' => $admin->recoveryCodes()[0]])
        ->assertRedirect(url('/admin'));

    $this->assertAuthenticatedAs($admin);
    $this->get('/admin/users')->assertOk();
});
