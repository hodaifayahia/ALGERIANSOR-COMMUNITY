<?php

namespace App\Policies;

use App\Models\SpaceMember;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;

/**
 * Membership rows in the admin relation manager (Phase 4 contract §5.2). Member pages go through SpacePolicy
 * (manageMembers, manageModerators) and SpaceMembership.
 */
class SpaceMemberPolicy
{
    use ChecksInstitution;

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Space');
    }

    public function view(User $user, SpaceMember $member): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Update:Space');
    }

    public function update(User $user, SpaceMember $member): bool
    {
        return $this->managesSpaceOf($user, $member);
    }

    public function delete(User $user, SpaceMember $member): bool
    {
        return $this->managesSpaceOf($user, $member);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, SpaceMember $member): bool
    {
        return false;
    }

    public function forceDelete(User $user, SpaceMember $member): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    protected function managesSpaceOf(User $user, SpaceMember $member): bool
    {
        $space = $member->space;

        return $space !== null && $user->checkPermissionTo('Update:Space') && $this->sameInstitution($user, $space);
    }
}
