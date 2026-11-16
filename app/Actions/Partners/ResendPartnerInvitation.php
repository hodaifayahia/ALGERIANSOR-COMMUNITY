<?php

namespace App\Actions\Partners;

use App\Enums\PartnerApplicationStatus;
use App\Http\Controllers\AcceptInvitationController;
use App\Models\Activity;
use App\Models\PartnerApplication;
use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use App\Notifications\Partners\PartnerApplicationApproved;

/**
 * Sends a new invitation link to the partner account of an approved application that has never signed in nor
 * accepted an earlier invitation (D12). The account's unusable password is rotated first, which kills every link sent before, then the new link
 * is e-mailed to the account's current address in its language and an `invitation_sent` entry is written.
 *
 * Same decision family as approving: the reviewer needs Approve:PartnerApplication.
 */
class ResendPartnerInvitation
{
    /**
     * The partner account that can still receive an invitation, or null: approved application, account active,
     * not deleted, still a partner, never signed in and invitation not accepted yet.
     *
     * An accepted invitation is consumed: the partner may already have chosen a password on the reset page without
     * signing in, and resending would replace it with a random one. From then on "Forgot password" is the way back.
     */
    public static function invitee(PartnerApplication $application): ?User
    {
        if ($application->status !== PartnerApplicationStatus::Approved || $application->trashed() || $application->user_id === null) {
            return null;
        }

        $user = $application->user;

        if ($user === null || ! $user->isActive() || ! $user->isPartner() || $user->last_login_at !== null || static::hasAccepted($user)) {
            return null;
        }

        return $user;
    }

    /**
     * Whether the partner has opened an invitation link: AcceptInvitationController logs `invitation_accepted` on the
     * account in the same transaction that consumes the link. Partner entries carry no institution, so the institution
     * scope is lifted for this internal check.
     */
    public static function hasAccepted(User $partner): bool
    {
        return Activity::query()
            ->withoutGlobalScope(InstitutionScope::class)
            ->where('subject_type', $partner->getMorphClass())
            ->where('subject_id', $partner->getKey())
            ->where('event', AcceptInvitationController::EVENT_INVITATION_ACCEPTED)
            ->exists();
    }

    public static function canResend(User $reviewer, PartnerApplication $application): bool
    {
        return $reviewer->checkPermissionTo('Approve:PartnerApplication')
            && $reviewer->can('view', $application)
            && static::invitee($application) !== null;
    }

    public function handle(PartnerApplication $application, User $reviewer): void
    {
        abort_unless($reviewer->checkPermissionTo('Approve:PartnerApplication') && $reviewer->can('view', $application), 403);

        $application->unsetRelation('user');
        $partner = static::invitee($application);

        if ($partner === null) {
            throw PartnerApplicationDecisionRefused::invitationNotResendable();
        }

        $partner->rotateUnusablePassword();

        activity()
            ->performedOn($application)
            ->causedBy($reviewer)
            ->event(ApprovePartnerApplication::EVENT_INVITATION_SENT)
            ->withProperties(['resent' => true])
            ->log(ApprovePartnerApplication::EVENT_INVITATION_SENT);

        $organization = $application->organization;

        $partner->notify(new PartnerApplicationApproved(
            InvitationLink::for($partner),
            $organization !== null
                ? (string) $organization->getTranslation('name', $partner->locale->value)
                : $application->organization_name,
            $partner->name,
        ));
    }
}
