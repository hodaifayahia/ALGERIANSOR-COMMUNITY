<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\User;

/**
 * A department that still has members cannot be deleted.
 */
class DepartmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Department');
    }

    public function view(User $user, Department $department): bool
    {
        return $user->checkPermissionTo('View:Department');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Department');
    }

    public function update(User $user, Department $department): bool
    {
        return $user->checkPermissionTo('Update:Department');
    }

    /**
     * Load `withCount('profiles')` in tables to avoid one query per row.
     */
    public function delete(User $user, Department $department): bool
    {
        return $user->checkPermissionTo('Delete:Department') && ! $department->hasMembers();
    }

    /**
     * Bulk actions cannot check each record: skip departments with members when deleting in bulk.
     */
    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Department');
    }
}
