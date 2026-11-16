<?php

namespace App\Policies;

use App\Models\Cause;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;

/**
 * Shared causes (SDGs and national causes, null institution) are visible to everyone holding the permission and
 * edited by national administrators only; local causes belong to one institution.
 */
class CausePolicy
{
    use ChecksInstitution;

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Cause');
    }

    public function view(User $user, Cause $cause): bool
    {
        return $user->checkPermissionTo('View:Cause') && ($cause->isShared() || $this->sameInstitution($user, $cause));
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Cause');
    }

    public function update(User $user, Cause $cause): bool
    {
        return $user->checkPermissionTo('Update:Cause') && $this->canManageShared($user, $cause);
    }

    public function delete(User $user, Cause $cause): bool
    {
        return $user->checkPermissionTo('Delete:Cause') && $this->canManageShared($user, $cause);
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Cause');
    }
}
