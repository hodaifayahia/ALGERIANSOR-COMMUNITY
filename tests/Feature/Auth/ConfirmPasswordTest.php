<?php

use App\Enums\Role;
use Inertia\Testing\AssertableInertia;

/*
 * Password confirmation (Fortify's `password.confirm`), used before sensitive account actions.
 */

it('renders the password confirmation page', function (): void {
    asStudent();

    $this->get(route('password.confirm'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('auth/ConfirmPassword'));
});

it('confirms the password and remembers it for a while', function (): void {
    asStudent();

    $this->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertRedirect()
        ->assertSessionHas('auth.password_confirmed_at');
});

it('refuses a wrong password', function (): void {
    $this->actingAs(createUser(Role::Teacher))
        ->from(route('password.confirm'))
        ->post(route('password.confirm.store'), ['password' => 'not-the-password'])
        ->assertSessionHasErrors('password')
        ->assertSessionMissing('auth.password_confirmed_at');
});

it('throttles password confirmation attempts per member', function (): void {
    $this->freezeTime();
    asStudent();
    $throttled = __('account.throttle.password_confirmation', ['seconds' => 60]);

    foreach (range(1, 5) as $attempt) {
        $this->from(route('password.confirm'))
            ->post(route('password.confirm.store'), ['password' => "not-the-password-{$attempt}"])
            ->assertSessionHasErrors('password');
    }

    $this->from(route('password.confirm'))
        ->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertRedirect(route('password.confirm'))
        ->assertSessionHasErrors(['password' => $throttled])
        ->assertSessionMissing('auth.password_confirmed_at');

    $this->postJson(route('password.confirm.store'), ['password' => 'password'])
        ->assertTooManyRequests()
        ->assertJsonValidationErrors(['password' => $throttled]);

    // The count belongs to the account, not to the connection: another member can still confirm.
    $this->actingAs(createUser(Role::Teacher))
        ->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('auth.password_confirmed_at');
});
