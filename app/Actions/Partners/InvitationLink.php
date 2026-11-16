<?php

namespace App\Actions\Partners;

use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * The single-use invitation link of an approved partner (D12): a temporary signed URL valid for
 * `asr.partners.invitation_expires_days` days, carrying the keyed hash of the account's id, lower-cased e-mail and
 * current (unusable) password (User::invitationHash()). Rotating that password (on acceptance or when the invitation
 * is resent) or correcting the e-mail address invalidates every link issued before.
 */
final class InvitationLink
{
    public static function for(User $user): string
    {
        return URL::temporarySignedRoute(
            'invitation.accept',
            now()->addDays(self::validityDays()),
            ['user' => $user->uuid, 'h' => $user->invitationHash()],
        );
    }

    public static function validityDays(): int
    {
        return max(1, (int) config('asr.partners.invitation_expires_days'));
    }
}
