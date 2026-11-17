<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\SpaceAccess;
use App\Enums\SpaceMemberStatus;
use App\Models\Space;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;
use App\Support\Community\CommunityAccess;

/**
 * Community spaces (Phase 4 contract §5.2). Administrators act through the `community` permissions on their
 * institution; teachers and students through rule-based member abilities (membership + space role, ADR P4-C).
 */
class SpacePolicy
{
    use ChecksInstitution;

    public function __construct(private readonly CommunityAccess $access) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Space');
    }

    /**
     * Administrators with View:Space; participants unless banned, and invite-only spaces only for active or invited
     * members (ADR P4-N).
     */
    public function view(User $user, Space $space): bool
    {
        if (! $this->sameInstitution($user, $space)) {
            return false;
        }

        if ($user->checkPermissionTo('View:Space')) {
            return true;
        }

        if (! $this->access->canParticipate($user)) {
            return false;
        }

        $membership = $this->access->membership($user, $space);

        if ($membership?->isBanned()) {
            return false;
        }

        return $space->access !== SpaceAccess::Invite
            || in_array($membership?->status, [SpaceMemberStatus::Active, SpaceMemberStatus::Invited], true);
    }

    /**
     * Reading the posts: open spaces for every participant who is not banned, otherwise active members only.
     */
    public function viewPosts(User $user, Space $space): bool
    {
        if (! $this->sameInstitution($user, $space) || ! $this->access->canParticipate($user)) {
            return false;
        }

        if ($this->access->isBanned($user, $space)) {
            return false;
        }

        return $space->access === SpaceAccess::Open || $this->access->isActiveMember($user, $space);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Space')
            || ($user->primaryRole() === Role::Teacher && $this->access->canParticipate($user));
    }

    public function update(User $user, Space $space): bool
    {
        return $this->sameInstitution($user, $space)
            && ($user->checkPermissionTo('Update:Space') || $this->isParticipatingOwner($user, $space));
    }

    public function delete(User $user, Space $space): bool
    {
        return $this->sameInstitution($user, $space)
            && ($user->checkPermissionTo('Delete:Space') || $this->isParticipatingOwner($user, $space));
    }

    public function restore(User $user, Space $space): bool
    {
        return $this->sameInstitution($user, $space) && $user->checkPermissionTo('Restore:Space');
    }

    public function forceDelete(User $user, Space $space): bool
    {
        return $this->sameInstitution($user, $space) && $user->checkPermissionTo('ForceDelete:Space');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Space');
    }

    /**
     * No bulk restoration or permanent deletion.
     */
    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function join(User $user, Space $space): bool
    {
        return $this->canEnter($user, $space) && $space->access === SpaceAccess::Open;
    }

    public function requestToJoin(User $user, Space $space): bool
    {
        return $this->canEnter($user, $space) && $space->access === SpaceAccess::Request;
    }

    public function respondToInvitation(User $user, Space $space): bool
    {
        return $this->sameInstitution($user, $space)
            && $this->access->canParticipate($user)
            && $this->access->membership($user, $space)?->status === SpaceMemberStatus::Invited;
    }

    /**
     * Active members leave; the owner cannot (an administrator transfers ownership first).
     */
    public function leave(User $user, Space $space): bool
    {
        $membership = $this->access->membership($user, $space);

        return $membership !== null && $membership->isActive() && ! $membership->isOwner();
    }

    /**
     * Posting and commenting: active, not muted participants.
     */
    public function post(User $user, Space $space): bool
    {
        return $this->sameInstitution($user, $space)
            && $this->access->canParticipate($user)
            && $this->access->isActiveMember($user, $space)
            && ! $this->access->isMuted($user, $space);
    }

    /**
     * Space owner or moderator (pin, close comments, hide content, members).
     */
    public function moderate(User $user, Space $space): bool
    {
        return $this->access->canParticipate($user)
            && $this->sameInstitution($user, $space)
            && $this->access->isModerator($user, $space);
    }

    public function manageMembers(User $user, Space $space): bool
    {
        return $this->moderate($user, $space)
            || ($user->checkPermissionTo('Update:Space') && $this->sameInstitution($user, $space));
    }

    /**
     * Roles and club offices: the owner, or an administrator.
     */
    public function manageModerators(User $user, Space $space): bool
    {
        return $this->isParticipatingOwner($user, $space)
            || ($user->checkPermissionTo('Update:Space') && $this->sameInstitution($user, $space));
    }

    protected function canEnter(User $user, Space $space): bool
    {
        return $this->access->canParticipate($user)
            && $this->sameInstitution($user, $space)
            && $this->access->membership($user, $space) === null;
    }

    protected function isParticipatingOwner(User $user, Space $space): bool
    {
        return $this->access->canParticipate($user) && $this->access->isOwner($user, $space);
    }
}
