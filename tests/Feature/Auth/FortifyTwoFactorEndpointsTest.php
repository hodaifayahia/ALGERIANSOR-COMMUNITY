<?php

use App\Models\User;
use Laravel\Fortify\Fortify;
use Tests\Feature\Integration\Support\Journey;

/*
 * Fortify's own two-factor endpoints (Features::twoFactorAuthentication with `confirm` and `confirmPassword`,
 * config/fortify.php). The Security page drives the same actions through Livewire; these routes stay registered,
 * so they must keep requiring a signed-in member and a recently confirmed password.
 */

dataset('two-factor endpoints', [
    'enable' => ['post', 'two-factor.enable'],
    'confirm' => ['post', 'two-factor.confirm'],
    'qr code' => ['get', 'two-factor.qr-code'],
    'secret key' => ['get', 'two-factor.secret-key'],
    'recovery codes' => ['get', 'two-factor.recovery-codes'],
    'regenerate recovery codes' => ['post', 'two-factor.regenerate-recovery-codes'],
    'disable' => ['delete', 'two-factor.disable'],
]);

it('sends guests to the sign-in page', function (string $method, string $routeName): void {
    $this->{$method}(route($routeName))->assertRedirect(route('login'));
    $this->{$method.'Json'}(route($routeName))->assertUnauthorized();
})->with('two-factor endpoints');

it('asks a signed-in member to confirm their password first', function (string $method, string $routeName): void {
    $member = User::factory()->student()->withTwoFactor()->create();
    $secret = $member->two_factor_secret;
    $recoveryCodes = $member->two_factor_recovery_codes;

    $this->actingAs($member);

    $this->{$method}(route($routeName))->assertRedirect(route('password.confirm'));
    $this->{$method.'Json'}(route($routeName))->assertStatus(423);

    expect($member->refresh())
        ->two_factor_secret->toBe($secret)
        ->two_factor_recovery_codes->toBe($recoveryCodes)
        ->two_factor_confirmed_at->not->toBeNull();
})->with('two-factor endpoints');

it('runs the whole set-up through the endpoints once the password is confirmed', function (): void {
    $member = asStudent();

    $this->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertSessionHas('auth.password_confirmed_at');

    // Nothing to show before the set-up starts.
    $this->getJson(route('two-factor.qr-code'))->assertOk()->assertExactJson([]);
    $this->getJson(route('two-factor.secret-key'))->assertNotFound();
    $this->getJson(route('two-factor.recovery-codes'))->assertOk()->assertExactJson([]);

    $this->from(route('password.confirm'))
        ->post(route('two-factor.enable'))
        ->assertRedirect(route('password.confirm'))
        ->assertSessionHas('status', Fortify::TWO_FACTOR_AUTHENTICATION_ENABLED);

    $member->refresh();
    $secret = Fortify::currentEncrypter()->decrypt($member->two_factor_secret);

    expect($member->two_factor_confirmed_at)->toBeNull()
        ->and($member->hasEnabledTwoFactorAuthentication())->toBeFalse()
        ->and($member->recoveryCodes())->toHaveCount(8);

    // Enabling again during the set-up keeps the secret already scanned by the authenticator app.
    $this->postJson(route('two-factor.enable'))->assertOk();
    expect(Fortify::currentEncrypter()->decrypt($member->refresh()->two_factor_secret))->toBe($secret);

    $qrCode = $this->getJson(route('two-factor.qr-code'))
        ->assertOk()
        ->assertJsonPath('url', $member->twoFactorQrCodeUrl());

    expect($qrCode->json('svg'))->toContain('<svg')
        ->and($qrCode->json('url'))->toStartWith('otpauth://totp/')->toContain('secret='.$secret);

    $this->getJson(route('two-factor.secret-key'))
        ->assertOk()
        ->assertExactJson(['secretKey' => $secret]);

    $this->getJson(route('two-factor.recovery-codes'))
        ->assertOk()
        ->assertExactJson($member->recoveryCodes());

    $this->postJson(route('two-factor.confirm'), ['code' => Journey::totp($member)])->assertOk();

    expect($member->refresh()->two_factor_confirmed_at)->not->toBeNull()
        ->and($member->hasEnabledTwoFactorAuthentication())->toBeTrue();

    $previousCodes = $member->recoveryCodes();

    $this->from(route('password.confirm'))
        ->post(route('two-factor.regenerate-recovery-codes'))
        ->assertRedirect(route('password.confirm'))
        ->assertSessionHas('status', Fortify::RECOVERY_CODES_GENERATED);

    $newCodes = $member->refresh()->recoveryCodes();

    expect($newCodes)->toHaveCount(8)
        ->and(array_intersect($newCodes, $previousCodes))->toBe([]);

    $this->getJson(route('two-factor.recovery-codes'))->assertExactJson($newCodes);

    $this->from(route('password.confirm'))
        ->delete(route('two-factor.disable'))
        ->assertRedirect(route('password.confirm'))
        ->assertSessionHas('status', Fortify::TWO_FACTOR_AUTHENTICATION_DISABLED);

    expect($member->refresh())
        ->two_factor_secret->toBeNull()
        ->two_factor_recovery_codes->toBeNull()
        ->two_factor_confirmed_at->toBeNull();

    $this->getJson(route('two-factor.secret-key'))->assertNotFound();
    $this->getJson(route('two-factor.recovery-codes'))->assertExactJson([]);
});

it('rejects an invalid confirmation code', function (): void {
    $member = asStudent();
    $this->withSession(['auth.password_confirmed_at' => now()->unix()]);

    $this->postJson(route('two-factor.enable'))->assertOk();
    $validCode = Journey::totp($member->refresh());
    $invalidCode = $validCode === '000000' ? '111111' : '000000';

    $this->postJson(route('two-factor.confirm'), ['code' => $invalidCode])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');

    $this->from(route('password.confirm'))
        ->post(route('two-factor.confirm'), ['code' => ''])
        ->assertRedirect(route('password.confirm'))
        ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');

    expect($member->refresh()->two_factor_confirmed_at)->toBeNull()
        ->and($member->hasEnabledTwoFactorAuthentication())->toBeFalse();
});

it('refuses to confirm when no set-up was started', function (): void {
    $member = asStudent();
    $this->withSession(['auth.password_confirmed_at' => now()->unix()]);

    $this->postJson(route('two-factor.confirm'), ['code' => '123456'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');

    expect($member->refresh())
        ->two_factor_secret->toBeNull()
        ->two_factor_confirmed_at->toBeNull();
});

it('asks for the password again once the confirmation has expired', function (): void {
    $member = asStudent();
    $this->withSession(['auth.password_confirmed_at' => now()->subSeconds(config('auth.password_timeout') + 60)->unix()]);

    $this->postJson(route('two-factor.enable'))->assertStatus(423);

    expect($member->refresh()->two_factor_secret)->toBeNull();
});
