<?php

namespace App\Policies;

use App\Models\TeamMember;
use App\Models\User;

/**
 * Team members (platform-level): CRUD by permission; withdrawing photo consent is an update.
 */
class TeamMemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:TeamMember');
    }

    public function view(User $user, TeamMember $member): bool
    {
        return $user->checkPermissionTo('View:TeamMember');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:TeamMember');
    }

    public function update(User $user, TeamMember $member): bool
    {
        return $user->checkPermissionTo('Update:TeamMember');
    }

    public function reorder(User $user): bool
    {
        return $user->checkPermissionTo('Update:TeamMember');
    }

    public function withdrawConsent(User $user, TeamMember $member): bool
    {
        return $user->checkPermissionTo('Update:TeamMember');
    }

    public function delete(User $user, TeamMember $member): bool
    {
        return $user->checkPermissionTo('Delete:TeamMember');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:TeamMember');
    }
}
