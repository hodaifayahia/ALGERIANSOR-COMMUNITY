<?php

use App\Actions\Partners\InvitationLink;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Controllers\AcceptInvitationController;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/*
 * The single-use signed invitation of an approved partner (D12): it verifies the e-mail, kills itself by rotating the
 * unusable password and forwards to Fortify's reset-password page with a fresh token. Every other use is a 403.
 */

/**
 * A partner account as the approval creates it: active, e-mail not verified, never signed in.
 */
function invitedPartner(array $attributes = []): User
{
    return User::factory()->partner()->unverified()->create(array_replace([
        'password' => Str::password(32),
        'last_login_at' => null,
    ], $attributes));
}

it('verifies the e-mail, rotates the password, logs the acceptance and forwards to the reset page', function (): void {
    $partner = invitedPartner();
    $passwordHash = $partner->getAuthPassword();

    $response = $this->get(InvitationLink::for($partner));

    $partner->refresh();

    expect($partner->hasVerifiedEmail())->toBeTrue()
        ->and($partner->getAuthPassword())->not->toBe($passwordHash);

    $response->assertRedirect();
    $location = (string) $response->headers->get('Location');

    expect($location)->toStartWith(url('/reset-password/'))
        ->and($location)->toContain('email='.urlencode($partner->email));

    $token = basename((string) parse_url($location, PHP_URL_PATH));

    expect(Password::broker()->tokenExists($partner, $token))->toBeTrue();

    $entry = Activity::query()
        ->where('subject_type', $partner->getMorphClass())
        ->where('subject_id', $partner->id)
        ->where('event', AcceptInvitationController::EVENT_INVITATION_ACCEPTED)
        ->sole();

    expect($entry->causer_id)->toBeNull();
});

it('works only once', function (): void {
    $partner = invitedPartner();
    $link = InvitationLink::for($partner);

    $this->get($link)->assertRedirect();
    $this->get($link)->assertForbidden()->assertSee(__('asr.access.invitation_invalid'));
});

it('no longer works once the partner has chosen a password', function (): void {
    $partner = invitedPartner();
    $link = InvitationLink::for($partner);

    $partner->forceFill(['password' => Hash::make('a-new-strong-password')])->save();

    $this->get($link)->assertForbidden();
});

it('no longer works once the e-mail address has been corrected, while a link sent to the new address does', function (): void {
    $partner = invitedPartner(['email' => 'bob@corp.example']);
    $passwordHash = $partner->getAuthPassword();
    $oldLink = InvitationLink::for($partner);

    $partner->forceFill(['email' => 'rob@corp.example'])->save();

    $this->get($oldLink)->assertForbidden();

    $partner->refresh();

    expect($partner->hasVerifiedEmail())->toBeFalse()
        ->and($partner->getAuthPassword())->toBe($passwordHash);

    $this->get(InvitationLink::for($partner))->assertRedirect();

    expect($partner->refresh()->hasVerifiedEmail())->toBeTrue();
});

it('survives a change of letter case in the e-mail address', function (): void {
    $partner = invitedPartner(['email' => 'rob@corp.example']);
    $link = InvitationLink::for($partner);

    $partner->forceFill(['email' => 'Rob@Corp.example'])->save();

    $this->get($link)->assertRedirect();
});

it('no longer works once the partner has signed in', function (): void {
    $partner = invitedPartner();
    $link = InvitationLink::for($partner);

    $partner->forceFill(['last_login_at' => now()])->save();

    $this->get($link)->assertForbidden();
});

it('refuses an expired link', function (): void {
    $partner = invitedPartner();
    $link = InvitationLink::for($partner);

    $this->travel(InvitationLink::validityDays() + 1)->days();

    $this->get($link)->assertForbidden();

    expect($partner->refresh()->hasVerifiedEmail())->toBeFalse();
});

it('refuses a tampered link', function (string $tampering): void {
    $partner = invitedPartner();
    $other = invitedPartner();
    $link = InvitationLink::for($partner);

    $tampered = match ($tampering) {
        'hash' => str_replace('h='.$partner->invitationHash(), 'h='.str_repeat('a', 64), $link),
        'user' => str_replace($partner->uuid, $other->uuid, $link),
        'unsigned' => URL::route('invitation.accept', ['user' => $partner->uuid, 'h' => $partner->invitationHash()]),
    };

    $this->get($tampered)->assertForbidden();

    expect($partner->refresh()->hasVerifiedEmail())->toBeFalse();
})->with(['hash', 'user', 'unsigned']);

it('refuses a signed link whose hash does not match', function (): void {
    $partner = invitedPartner();

    $link = URL::temporarySignedRoute('invitation.accept', now()->addDay(), ['user' => $partner->uuid, 'h' => 'not-the-hash']);

    $this->get($link)->assertForbidden();
});

it('refuses inactive and non-partner accounts', function (string $case): void {
    $user = match ($case) {
        'suspended' => invitedPartner(['status' => AccountStatus::Suspended]),
        'deleted' => invitedPartner(),
        'student' => createUser(Role::Student, ['last_login_at' => null]),
    };

    $link = InvitationLink::for($user);

    if ($case === 'deleted') {
        $user->delete();
    }

    $this->get($link)->assertForbidden();
})->with(['suspended', 'deleted', 'student']);

it('refuses an unknown account', function (): void {
    $link = URL::temporarySignedRoute('invitation.accept', now()->addDay(), ['user' => (string) Str::uuid7(), 'h' => 'x']);

    $this->get($link)->assertForbidden();
});

it('sends a signed-in visitor away', function (): void {
    $partner = invitedPartner();
    $link = InvitationLink::for($partner);

    $this->actingAs(createUser(Role::Student))
        ->get($link)
        ->assertRedirect();

    expect($partner->refresh()->hasVerifiedEmail())->toBeFalse();
});
