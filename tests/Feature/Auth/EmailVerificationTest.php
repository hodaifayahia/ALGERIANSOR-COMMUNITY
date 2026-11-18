<?php

use App\Enums\Role;
use App\Models\User;
use App\Notifications\Auth\QueuedVerifyEmail;
use App\Settings\GeneralSettings;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;

/*
 * E-mail verification (Fortify): the notice page, the signed verification link and resending the link.
 */

function verificationUrlFor(User $user): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $user->getKey(),
        'hash' => sha1($user->getEmailForVerification()),
    ]);
}

it('shows the verification notice to unverified members', function (): void {
    $student = User::factory()->unverified()->student()->create();

    $this->actingAs($student)
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('auth/VerifyEmail')
            ->where('email', $student->email)
            ->where('awaitingApproval', false));
});

it('gives the verification notice the programme contact address', function (): void {
    GeneralSettings::fake(['contact_email' => 'asr@univ-ghardaia.dz']);
    $student = User::factory()->unverified()->student()->create();

    $this->actingAs($student)
        ->get(route('verification.notice'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('auth/VerifyEmail')
            ->where('supportEmail', 'asr@univ-ghardaia.dz'));
});

it('leaves the contact address out of the verification notice when none is configured', function (): void {
    GeneralSettings::fake(['contact_email' => null]);
    $student = User::factory()->unverified()->student()->create();

    $this->actingAs($student)
        ->get(route('verification.notice'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('supportEmail', null));
});

it('tells teachers awaiting approval that a review follows the verification', function (): void {
    $teacher = User::factory()->unverified()->pending()->teacher()->create();

    $this->actingAs($teacher)
        ->get(route('verification.notice'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('awaitingApproval', true));
});

it('sends verified members on from the verification notice', function (): void {
    $student = createUser(Role::Student);

    $this->actingAs($student)->get(route('verification.notice'))->assertRedirect(route('dashboard'));
});

it('verifies the e-mail address and opens the member panel', function (): void {
    Event::fake([Verified::class]);
    $student = User::factory()->unverified()->student()->create();

    $this->actingAs($student)->get(verificationUrlFor($student))->assertRedirect(url('/student'));

    expect($student->fresh()?->hasVerifiedEmail())->toBeTrue();
    Event::assertDispatched(Verified::class);
});

it('sends verified teachers awaiting approval to the pending page with a confirmation', function (): void {
    $teacher = User::factory()->unverified()->pending()->teacher()->create();

    $this->actingAs($teacher)
        ->get(verificationUrlFor($teacher))
        ->assertRedirect(route('account.pending'))
        ->assertSessionHas('success', __('account.verify.verified'));

    expect($teacher->fresh()?->hasVerifiedEmail())->toBeTrue();
});

it('rejects a verification link for another address', function (): void {
    $student = User::factory()->unverified()->student()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $student->getKey(),
        'hash' => sha1('someone.else@univ-ghardaia.dz'),
    ]);

    $this->actingAs($student)->get($url)->assertForbidden();

    expect($student->fresh()?->hasVerifiedEmail())->toBeFalse();
});

it('resends the verification link', function (): void {
    Notification::fake();
    $student = User::factory()->unverified()->student()->create();

    $this->actingAs($student)
        ->from(route('verification.notice'))
        ->post(route('verification.send'))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('status', 'verification-link-sent');

    Notification::assertSentTo($student, QueuedVerifyEmail::class);
});
