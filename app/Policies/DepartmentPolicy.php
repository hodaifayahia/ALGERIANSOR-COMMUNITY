<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;

/**
 * Departments of the user's institution only (national administrators: all). A department that still has members
 * cannot be deleted.
 */
class DepartmentPolicy
{
    use ChecksInstitution;

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Department');
    }

    public function view(User $user, Department $department): bool
    {
        return $user->checkPermissionTo('View:Department') && $this->sameInstitution($user, $department);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Department');
    }

    public function update(User $user, Department $department): bool
    {
        return $user->checkPermissionTo('Update:Department') && $this->sameInstitution($user, $department);
    }

    /**
     * Load `withCount('profiles')` in tables to avoid one query per row.
     */
    public function delete(User $user, Department $department): bool
    {
        return $user->checkPermissionTo('Delete:Department')
            && $this->sameInstitution($user, $department)
            && ! $department->hasMembers();
    }

    /**
     * Bulk deletes authorise each record (authorizeIndividualRecords('delete')); this only checks the permission.
     */
    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Department');
    }
}
