<?php

namespace App\Policies;

use App\Models\Institution;
use App\Models\User;

/**
 * Institutions (ADR-041/042): institution administrators view and edit their own institution only (national-only
 * fields are enforced by the resource); national administrators create and delete institutions. The primary
 * institution and institutions that still have faculties, members or local causes cannot be deleted. Not
 * soft-deleted.
 */
class InstitutionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Institution');
    }

    public function view(User $user, Institution $institution): bool
    {
        return $user->checkPermissionTo('View:Institution') && $this->isOwnOrNational($user, $institution);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Institution') && $user->canAccessAllInstitutions();
    }

    public function update(User $user, Institution $institution): bool
    {
        return $user->checkPermissionTo('Update:Institution') && $this->isOwnOrNational($user, $institution);
    }

    public function delete(User $user, Institution $institution): bool
    {
        return $user->checkPermissionTo('Delete:Institution')
            && $user->canAccessAllInstitutions()
            && ! $institution->isPrimary()
            && ! $institution->hasDependents();
    }

    /**
     * Institutions are never deleted in bulk (each deletion checks its dependents).
     */
    public function deleteAny(User $user): bool
    {
        return false;
    }

    protected function isOwnOrNational(User $user, Institution $institution): bool
    {
        return $user->canAccessAllInstitutions()
            || ($user->institution_id !== null && (int) $institution->getKey() === $user->institution_id);
    }
}
