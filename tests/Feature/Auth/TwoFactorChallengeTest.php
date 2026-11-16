<?php

use App\Models\User;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

/*
 * Two-factor challenge (Fortify): members with confirmed two-factor authentication finish signing in with a code
 * from their authenticator app or a recovery code.
 */

function currentTwoFactorCode(User $user): string
{
    return app(Google2FA::class)->getCurrentOtp(Fortify::currentEncrypter()->decrypt($user->two_factor_secret));
}

it('asks members with two-factor authentication for a code after the password', function (): void {
    Sleep::fake();
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHas('login.id', $admin->getKey());

    $this->assertGuest();
});

it('renders the two-factor challenge page', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->withSession(['login.id' => $admin->getKey()])
        ->get(route('two-factor.login'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('auth/TwoFactorChallenge'));
});

it('sends visitors without a pending sign-in back to the login page', function (): void {
    $this->get(route('two-factor.login'))->assertRedirect(route('login'));
});

it('signs the member in with a valid code', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->withSession(['login.id' => $admin->getKey()])
        ->post(route('two-factor.login.store'), ['code' => currentTwoFactorCode($admin)])
        ->assertRedirect(url('/admin'));

    $this->assertAuthenticatedAs($admin);
});

it('signs the member in with a recovery code, which is then used up', function (): void {
    $student = User::factory()->student()->withTwoFactor()->create();
    $recoveryCode = $student->recoveryCodes()[0];

    $this->withSession(['login.id' => $student->getKey()])
        ->post(route('two-factor.login.store'), ['recovery_code' => $recoveryCode])
        ->assertRedirect(url('/student'));

    $this->assertAuthenticatedAs($student);
    expect($student->fresh()?->recoveryCodes())->not->toContain($recoveryCode);
});

it('refuses a wrong code', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();

    $this->withSession(['login.id' => $admin->getKey()])
        ->post(route('two-factor.login.store'), ['code' => '000000'])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

it('shows the throttle message on the field of the current mode', function (string $field, string $hiddenField): void {
    $this->freezeTime();
    $student = User::factory()->student()->withTwoFactor()->create();
    $this->withSession(['login.id' => $student->getKey()]);

    foreach (range(1, 5) as $attempt) {
        $this->from(route('two-factor.login'))
            ->post(route('two-factor.login.store'), [$field => "wrong-{$attempt}"])
            ->assertSessionHasErrors($field);
    }

    $this->from(route('two-factor.login'))
        ->post(route('two-factor.login.store'), [$field => 'wrong-6'])
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHasErrors([$field => __('account.throttle.two_factor', ['seconds' => 60])])
        ->assertSessionDoesntHaveErrors($hiddenField);

    $this->assertGuest();
})->with([
    'authenticator code' => ['code', 'recovery_code'],
    'recovery code' => ['recovery_code', 'code'],
]);
