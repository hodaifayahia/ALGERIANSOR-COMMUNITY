<?php

namespace App\Policies;

use App\Models\Badge;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;
use App\Support\Campus\CampusParticipation;

/**
 * Badges (Phase 8 contract §5.2, ADR P8-I): the national catalogue is managed with `*:Badge`; `Award:Badge` awards and
 * revokes manually, for members of the administrator's institution (every institution when national), while the
 * `gamification` module is on.
 */
class BadgePolicy
{
    use ChecksInstitution;

    public const string FEATURE = 'gamification';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Badge');
    }

    public function view(User $user, Badge $badge): bool
    {
        return $user->checkPermissionTo('View:Badge');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Badge');
    }

    public function update(User $user, Badge $badge): bool
    {
        return $user->checkPermissionTo('Update:Badge');
    }

    public function delete(User $user, Badge $badge): bool
    {
        return $user->checkPermissionTo('Delete:Badge');
    }

    public function restore(User $user, Badge $badge): bool
    {
        return $user->checkPermissionTo('Restore:Badge');
    }

    public function forceDelete(User $user, Badge $badge): bool
    {
        return $user->checkPermissionTo('ForceDelete:Badge');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Badge');
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Award the badge to a member; without a member, whether the administrator may award at all.
     */
    public function award(User $user, Badge $badge, ?User $member = null): bool
    {
        if (! $user->checkPermissionTo('Award:Badge') || ! CampusParticipation::featureOn(self::FEATURE) || $badge->trashed()) {
            return false;
        }

        return $member === null || $this->sameInstitution($user, $member);
    }

    public function revoke(User $user, Badge $badge, ?User $member = null): bool
    {
        return $this->award($user, $badge, $member);
    }
}
