<?php

namespace App\Actions\Partners;

use RuntimeException;

/**
 * A review decision on a partner application that the business rules refuse (contract §5.3): the application is
 * no longer pending, the contact e-mail already belongs to an account, a rejection has no reason, or the invitation
 * can no longer be resent. The message is translated in the reviewer's language.
 */
class PartnerApplicationDecisionRefused extends RuntimeException
{
    public static function notPending(): self
    {
        return new self(__('partners.errors.not_pending'));
    }

    public static function emailTaken(): self
    {
        return new self(__('partners.errors.email_taken'));
    }

    public static function reasonRequired(): self
    {
        return new self(__('partners.errors.reason_required'));
    }

    public static function invitationNotResendable(): self
    {
        return new self(__('partners.errors.invitation_not_resendable'));
    }
}
