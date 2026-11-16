<?php

use App\Enums\Role;
use App\Notifications\Auth\QueuedResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia;

/*
 * Password reset (Fortify): request a link by e-mail, then choose a new password.
 */

it('renders the forgot password page', function (): void {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('auth/ForgotPassword'));
});

it('e-mails a reset link to the member', function (): void {
    Notification::fake();
    $student = createUser(Role::Student);

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $student->email])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', __('passwords.sent'));

    Notification::assertSentTo($student, QueuedResetPassword::class);
});

it('throttles reset link requests from the same connection', function (): void {
    Notification::fake();
    $this->freezeTime();

    foreach (range(1, 5) as $attempt) {
        $this->from(route('password.request'))->post(route('password.email'), ['email' => "nobody{$attempt}@univ-ghardaia.dz"]);
    }

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'nobody6@univ-ghardaia.dz'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors(['email' => __('account.throttle.password_reset', ['seconds' => 60])]);
});

it('renders the reset password page with the token and e-mail address', function (): void {
    $this->get(route('password.reset', ['token' => 'reset-token', 'email' => 'amina.benaissa@univ-ghardaia.dz']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('auth/ResetPassword')
            ->where('token', 'reset-token')
            ->where('email', 'amina.benaissa@univ-ghardaia.dz'));
});

it('resets the password with a valid token', function (): void {
    $student = createUser(Role::Student);
    $token = Password::broker()->createToken($student);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $student->email,
        'password' => 'NewOasis2026Pass',
        'password_confirmation' => 'NewOasis2026Pass',
    ])->assertRedirect(route('login'))->assertSessionHas('status', __('passwords.reset'));

    expect(Hash::check('NewOasis2026Pass', (string) $student->fresh()?->password))->toBeTrue();
});

it('refuses an invalid reset token', function (): void {
    $student = createUser(Role::Student);

    $this->from(route('password.reset', ['token' => 'forged']))
        ->post(route('password.update'), [
            'token' => 'forged',
            'email' => $student->email,
            'password' => 'NewOasis2026Pass',
            'password_confirmation' => 'NewOasis2026Pass',
        ])
        ->assertSessionHasErrors(['email' => __('passwords.token')]);

    expect(Hash::check('password', (string) $student->fresh()?->password))->toBeTrue();
});
