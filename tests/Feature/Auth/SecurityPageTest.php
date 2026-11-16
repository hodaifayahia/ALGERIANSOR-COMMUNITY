<?php

use App\Enums\Role;
use App\Filament\Shared\Pages\Security;
use App\Models\User;
use Filament\Facades\Filament;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

use function Pest\Livewire\livewire;

/*
 * App\Filament\Shared\Pages\Security: two-factor authentication management with Fortify's action classes.
 */

function securityPageAs(User $member, string $panel): User
{
    Filament::setCurrentPanel($panel);
    test()->actingAs($member);

    return $member;
}

function totpFor(User $member): string
{
    return app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($member->two_factor_secret));
}

it('explains that two-factor authentication is mandatory for administrators', function (): void {
    $admin = createUser(Role::Admin);

    $this->actingAs($admin)
        ->get(route('filament.admin.pages.security'))
        ->assertOk()
        ->assertSee(__('account.security.two_factor.required.heading', [], 'ar'))
        ->assertSee(__('account.security.two_factor.state.disabled', [], 'ar'))
        ->assertSee(__('account.security.two_factor.actions.enable', [], 'ar'));
});

it('recommends two-factor authentication to other members without requiring it', function (): void {
    $student = createUser(Role::Student);

    $this->actingAs($student)
        ->get(route('filament.student.pages.security'))
        ->assertOk()
        ->assertSee(__('account.security.two_factor.recommended', [], 'ar'))
        ->assertDontSee(__('account.security.two_factor.required.heading', [], 'ar'));
});

it('enables, confirms, shows recovery codes and disables two-factor authentication', function (): void {
    $admin = securityPageAs(createUser(Role::Admin), 'admin');

    $page = livewire(Security::class)
        ->assertActionVisible('enableTwoFactor')
        ->assertActionHidden('disableTwoFactor')
        ->callAction('enableTwoFactor', data: ['password' => 'password'])
        ->assertHasNoFormErrors();

    $admin->refresh();
    expect($admin->two_factor_secret)->not->toBeNull()
        ->and($admin->two_factor_confirmed_at)->toBeNull();

    $page->assertActionVisible('confirmTwoFactor')
        ->assertSee(__('account.security.two_factor.setup.key_label', [], 'ar'))
        ->callAction('confirmTwoFactor', data: ['code' => totpFor($admin)])
        ->assertHasNoFormErrors()
        ->assertSet('revealedRecoveryCodes', $admin->refresh()->recoveryCodes());

    expect($admin->two_factor_confirmed_at)->not->toBeNull()
        ->and($admin->recoveryCodes())->toHaveCount(8);

    $page->callAction('hideRecoveryCodes')
        ->assertSet('revealedRecoveryCodes', [])
        ->callAction('disableTwoFactor', data: ['password' => 'password'])
        ->assertHasNoFormErrors();

    expect($admin->refresh())
        ->two_factor_secret->toBeNull()
        ->two_factor_recovery_codes->toBeNull()
        ->two_factor_confirmed_at->toBeNull();
});

it('asks for the current password before enabling two-factor authentication', function (): void {
    $teacher = securityPageAs(createUser(Role::Teacher), 'teacher');

    livewire(Security::class)
        ->callAction('enableTwoFactor', data: ['password' => 'not-the-password'])
        ->assertHasFormErrors(['password' => 'current_password']);

    expect($teacher->refresh()->two_factor_secret)->toBeNull();
});

it('refuses a wrong confirmation code', function (): void {
    $student = securityPageAs(createUser(Role::Student), 'student');

    livewire(Security::class)
        ->callAction('enableTwoFactor', data: ['password' => 'password'])
        ->callAction('confirmTwoFactor', data: ['code' => '000000'])
        ->assertHasFormErrors(['code']);

    expect($student->refresh()->two_factor_confirmed_at)->toBeNull();
});

it('never shows the secret of a pending setup to an administrator signed in as the member', function (): void {
    $student = securityPageAs(createUser(Role::Student), 'student');

    livewire(Security::class)
        ->callAction('enableTwoFactor', data: ['password' => 'password'])
        ->assertSeeHtml('id="two-factor-setup-key-label"');

    session(['impersonated_by' => createUser(Role::Admin)->id]);

    livewire(Security::class)
        ->assertActionVisible('confirmTwoFactor')
        ->assertDontSeeHtml('id="two-factor-setup-key-label"')
        ->assertViewHas('setupKey', null)
        ->assertViewHas('qrCodeSvg', null);
});

it('cancels an unconfirmed setup', function (): void {
    $student = securityPageAs(createUser(Role::Student), 'student');

    livewire(Security::class)
        ->callAction('enableTwoFactor', data: ['password' => 'password'])
        ->callAction('cancelTwoFactorSetup')
        ->assertActionVisible('enableTwoFactor');

    expect($student->refresh()->two_factor_secret)->toBeNull();
});

it('shows the recovery codes again after the password', function (): void {
    $admin = securityPageAs(User::factory()->admin()->withTwoFactor()->create(), 'admin');

    livewire(Security::class)
        ->assertSet('revealedRecoveryCodes', [])
        ->assertActionVisible('showRecoveryCodes')
        ->callAction('showRecoveryCodes', data: ['password' => 'password'])
        ->assertHasNoFormErrors()
        ->assertSet('revealedRecoveryCodes', $admin->recoveryCodes())
        ->assertSee($admin->recoveryCodes()[0]);
});

it('regenerates the recovery codes after the password', function (): void {
    $admin = securityPageAs(User::factory()->admin()->withTwoFactor()->create(), 'admin');
    $previousCodes = $admin->recoveryCodes();

    livewire(Security::class)
        ->callAction('regenerateRecoveryCodes', data: ['password' => 'password'])
        ->assertHasNoFormErrors()
        ->assertSet('revealedRecoveryCodes', $admin->refresh()->recoveryCodes());

    expect($admin->recoveryCodes())->toHaveCount(8)
        ->not->toBe($previousCodes);
});

it('keeps two-factor authentication when the password is wrong', function (): void {
    $admin = securityPageAs(User::factory()->admin()->withTwoFactor()->create(), 'admin');

    livewire(Security::class)
        ->callAction('disableTwoFactor', data: ['password' => 'not-the-password'])
        ->assertHasFormErrors(['password']);

    expect($admin->refresh()->two_factor_confirmed_at)->not->toBeNull();
});
