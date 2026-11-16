<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia;

/*
 * Fortify sign-in (`/login`): the Inertia page, the redirect to each member's home, refused accounts,
 * throttling and sign-out.
 */

it('renders the login page', function (): void {
    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('auth/Login')
            ->where('canResetPassword', true)
            ->where('canRegister', true));
});

it('sends each member to their own home after signing in', function (Closure $makeMember, Closure $target): void {
    Sleep::fake();
    $member = $makeMember();

    $this->post(route('login.store'), ['email' => $member->email, 'password' => 'password'])
        ->assertRedirect($target());

    $this->assertAuthenticatedAs($member);
})->with([
    'administrator' => [fn (): User => createUser(Role::Admin), fn (): string => url('/admin')],
    'teacher' => [fn (): User => createUser(Role::Teacher), fn (): string => url('/teacher')],
    'student' => [fn (): User => createUser(Role::Student), fn (): string => url('/student')],
    'staff member' => [fn (): User => createStaff(), fn (): string => url('/student')],
    'media cell member' => [fn (): User => createUser(Role::MediaCell), fn (): string => url('/student')],
    'teacher awaiting approval' => [fn (): User => User::factory()->pending()->teacher()->create(), fn (): string => route('account.pending')],
    'unverified student' => [fn (): User => User::factory()->unverified()->student()->create(), fn (): string => route('verification.notice')],
]);

it('returns to the page the member wanted before signing in', function (): void {
    Sleep::fake();
    $student = createUser(Role::Student);

    $this->withSession(['url.intended' => url('/student/onboarding')])
        ->post(route('login.store'), ['email' => $student->email, 'password' => 'password'])
        ->assertRedirect(url('/student/onboarding'));
});

it('accepts the e-mail address in any letter case', function (): void {
    Sleep::fake();
    $student = createUser(Role::Student, ['email' => 'amina.benaissa@univ-ghardaia.dz']);

    $this->post(route('login.store'), ['email' => 'Amina.Benaissa@UNIV-GHARDAIA.DZ', 'password' => 'password'])
        ->assertRedirect(url('/student'));

    $this->assertAuthenticatedAs($student);
});

it('sends Inertia visits to a panel with a full page visit', function (): void {
    Sleep::fake();
    $student = createUser(Role::Student);

    $this->withHeader('X-Inertia', 'true')
        ->post(route('login.store'), ['email' => $student->email, 'password' => 'password'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', url('/student'));
});

it('refuses a wrong password', function (): void {
    Sleep::fake();
    $student = createUser(Role::Student);

    $this->from(route('login'))
        ->post(route('login.store'), ['email' => $student->email, 'password' => 'not-the-password'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
});

it('refuses an unknown e-mail address with the same message', function (): void {
    Sleep::fake();

    $this->from(route('login'))
        ->post(route('login.store'), ['email' => 'nobody@univ-ghardaia.dz', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
});

it('refuses blocked accounts with the reason once the password is right', function (Closure $makeMember, string $messageKey): void {
    Sleep::fake();
    $member = $makeMember();

    $this->from(route('login'))
        ->post(route('login.store'), ['email' => $member->email, 'password' => 'password'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => __($messageKey)]);

    $this->assertGuest();
})->with([
    'suspended' => [fn (): User => User::factory()->suspended()->student()->create(), 'account.login.suspended'],
    'rejected' => [fn (): User => User::factory()->rejected()->teacher()->create(), 'account.login.rejected'],
    'deleted' => [fn (): User => tap(createUser(Role::Student))->delete(), 'account.login.unavailable'],
]);

it('does not reveal the status of a blocked account to someone without the password', function (): void {
    Sleep::fake();
    $member = User::factory()->suspended()->student()->create();

    $this->from(route('login'))
        ->post(route('login.store'), ['email' => $member->email, 'password' => 'not-the-password'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);
});

it('locks the sign-in form after five attempts per minute', function (): void {
    Sleep::fake();
    $this->freezeTime();
    $student = createUser(Role::Student);

    foreach (range(1, 5) as $attempt) {
        $this->from(route('login'))->post(route('login.store'), ['email' => $student->email, 'password' => 'wrong-password']);
    }

    $this->from(route('login'))
        ->post(route('login.store'), ['email' => $student->email, 'password' => 'password'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => __('account.throttle.login', ['seconds' => 60])]);

    $this->assertGuest();
});

it('records when the member last signed in without touching the account', function (): void {
    Sleep::fake();
    $this->travelTo(Carbon::parse('2026-11-15 08:00:00'));
    $student = createUser(Role::Student, ['last_login_at' => null]);
    $this->travelTo(Carbon::parse('2026-11-16 09:30:00'));

    $this->post(route('login.store'), ['email' => $student->email, 'password' => 'password']);

    $student->refresh();
    expect($student->last_login_at?->toDateTimeString())->toBe('2026-11-16 09:30:00')
        ->and($student->updated_at?->toDateTimeString())->toBe('2026-11-15 08:00:00');
});

it('signs the member out and goes back to the home page', function (): void {
    $student = asStudent();

    $this->post(route('logout'))->assertRedirect('/');

    $this->assertGuest();
    expect($student->fresh())->not->toBeNull();
});

it('lands on the home page after signing out from a panel', function (): void {
    asTeacher();

    $this->post(route('filament.teacher.auth.logout'))->assertRedirect(route('home'));

    $this->assertGuest();
});
