<?php

namespace App\Policies;

use App\Models\Faculty;
use App\Models\User;

/**
 * A faculty that still has departments or members cannot be deleted.
 */
class FacultyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Faculty');
    }

    public function view(User $user, Faculty $faculty): bool
    {
        return $user->checkPermissionTo('View:Faculty');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Faculty');
    }

    public function update(User $user, Faculty $faculty): bool
    {
        return $user->checkPermissionTo('Update:Faculty');
    }

    /**
     * Load `withCount(['departments', 'profiles'])` in tables to avoid one query per row.
     */
    public function delete(User $user, Faculty $faculty): bool
    {
        return $user->checkPermissionTo('Delete:Faculty') && ! $faculty->hasDependents();
    }

    /**
     * Bulk actions cannot check each record: skip faculties with dependents when deleting in bulk.
     */
    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Faculty');
    }
}
