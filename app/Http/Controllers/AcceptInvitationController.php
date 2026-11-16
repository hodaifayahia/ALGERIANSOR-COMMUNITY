<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

/**
 * Single-use signed invitation of an approved partner (D12). The route is `signed` (expired or tampered links get
 * Laravel's 403), `guest` (a signed-in visitor is sent home) and throttled.
 *
 * The link works once, for an active partner account that has never signed in, and only while it carries the keyed
 * hash of the account's current password: accepting it marks the e-mail verified, rotates the unusable password
 * (which kills this link and every older one), writes an `invitation_accepted` entry and forwards to Fortify's
 * reset-password page with a fresh token, where the partner chooses a password. Anything else is a 403 that explains
 * how to get a new invitation or use "Forgot password".
 *
 * The account is looked up by uuid here rather than by implicit route binding: partner accounts have no institution,
 * so a scoped binding would answer 404 to a signed-in visitor before `guest` could send them home, and a deleted
 * account gets the same explanatory 403 as every other invalid link.
 */
class AcceptInvitationController extends Controller
{
    public const string EVENT_INVITATION_ACCEPTED = 'invitation_accepted';

    public function __invoke(Request $request, string $user): RedirectResponse
    {
        $partner = User::withoutInstitutionScope()->withTrashed()->where('uuid', $user)->first();

        abort_unless($partner instanceof User && $this->accepts($request, $partner), 403, __('asr.access.invitation_invalid'));

        $token = DB::transaction(function () use ($partner): string {
            if (! $partner->hasVerifiedEmail()) {
                $partner->markEmailAsVerified();
            }

            $partner->rotateUnusablePassword();

            activity()
                ->performedOn($partner)
                ->event(self::EVENT_INVITATION_ACCEPTED)
                ->log(self::EVENT_INVITATION_ACCEPTED);

            return Password::broker()->createToken($partner);
        });

        return redirect()->route('password.reset', ['token' => $token, 'email' => $partner->email]);
    }

    protected function accepts(Request $request, User $user): bool
    {
        $hash = $request->query('h');

        return is_string($hash)
            && $user->isActive()
            && $user->isPartner()
            && $user->last_login_at === null
            && hash_equals($user->invitationHash(), $hash);
    }
}
