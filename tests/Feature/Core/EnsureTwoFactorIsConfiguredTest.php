<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Arr;

/*
 * Admin panel: administrators must confirm two-factor authentication (asr.security.admin_two_factor_required).
 */

it('sends administrators without two-factor authentication to the security page', function (string $path): void {
    $admin = createUser(Role::Admin);

    $this->actingAs($admin)->get($path)->assertRedirect(route('filament.admin.pages.security'));
})->with([
    'dashboard' => ['/admin'],
    'profile' => ['/admin/profile'],
    'privacy' => ['/admin/privacy'],
    'roles' => ['/admin/shield/roles'],
]);

it('opens the security page to administrators without two-factor authentication', function (): void {
    $admin = createUser(Role::Admin);

    $this->actingAs($admin)
        ->get(route('filament.admin.pages.security'))
        ->assertOk()
        ->assertSee(__('account.security.two_factor.required.heading', [], 'ar'))
        ->assertSee(__('account.security.two_factor.state.disabled', [], 'ar'));
});

it('explains the redirect on the security page', function (): void {
    $admin = createUser(Role::Admin);

    $this->actingAs($admin)
        ->withHeader('Sec-Fetch-Dest', 'document')
        ->followingRedirects()
        ->get('/admin')
        ->assertOk()
        ->assertSee(__('asr.access.two_factor_required', [], 'ar'));
});

it('lets administrators without two-factor authentication sign out', function (): void {
    $admin = createUser(Role::Admin);

    $this->actingAs($admin)
        ->post(route('filament.admin.auth.logout'))
        ->assertRedirect();

    $this->assertGuest();
});

it('opens the admin panel to administrators with confirmed two-factor authentication', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee(__('navigation.pages.admin_dashboard', [], 'ar'));
});

it('does not accept a two-factor secret that was never confirmed', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create(['two_factor_confirmed_at' => null]);

    $this->actingAs($admin)->get('/admin')->assertRedirect(route('filament.admin.pages.security'));
});

it('lets administrators in without two-factor authentication when the requirement is off', function (): void {
    config(['asr.security.admin_two_factor_required' => false]);
    $admin = createUser(Role::Admin);

    $this->actingAs($admin)->get('/admin')->assertOk();
});

it('does not require two-factor authentication from media cell members', function (): void {
    $member = createUser(Role::MediaCell);

    $this->actingAs($member)->get('/admin')->assertOk();
});

it('requires two-factor authentication from institution administrators too', function (): void {
    $administrator = createUser(Role::InstitutionAdmin);

    $this->actingAs($administrator)->get('/admin')->assertRedirect(route('filament.admin.pages.security'));

    $administrator->forceFill(Arr::only(
        User::factory()->withTwoFactor()->raw(),
        ['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'],
    ))->save();

    $this->actingAs($administrator->fresh())->get('/admin')->assertOk();
});

it('leaves two-factor authentication optional for partners', function (): void {
    $this->actingAs(createUser(Role::Partner))->get('/partner')->assertOk();
});
