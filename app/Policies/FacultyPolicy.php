<?php

namespace App\Policies;

use App\Models\Faculty;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;

/**
 * Faculties of the user's institution only (national administrators: all). A faculty that still has departments
 * or members cannot be deleted.
 */
class FacultyPolicy
{
    use ChecksInstitution;

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Faculty');
    }

    public function view(User $user, Faculty $faculty): bool
    {
        return $user->checkPermissionTo('View:Faculty') && $this->sameInstitution($user, $faculty);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Faculty');
    }

    public function update(User $user, Faculty $faculty): bool
    {
        return $user->checkPermissionTo('Update:Faculty') && $this->sameInstitution($user, $faculty);
    }

    /**
     * Load `withCount(['departments', 'profiles'])` in tables to avoid one query per row.
     */
    public function delete(User $user, Faculty $faculty): bool
    {
        return $user->checkPermissionTo('Delete:Faculty')
            && $this->sameInstitution($user, $faculty)
            && ! $faculty->hasDependents();
    }

    /**
     * Bulk deletes authorise each record (authorizeIndividualRecords('delete')); this only checks the permission.
     */
    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Faculty');
    }
}
