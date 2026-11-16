<?php

namespace App\Policies;

use App\Models\PartnerApplication;
use App\Models\User;

/**
 * "Become a partner" applications (ADR-044), reviewed by national administrators. Applications are created by the
 * public form only; only pending applications can be edited, approved or rejected.
 */
class PartnerApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:PartnerApplication');
    }

    public function view(User $user, PartnerApplication $application): bool
    {
        return $user->checkPermissionTo('View:PartnerApplication');
    }

    /**
     * Applications come from the public form (PartnerApplicationController), never from the admin panel.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Typo fixes only while the application waits for a decision; a withdrawn or expired (trashed) one is frozen.
     */
    public function update(User $user, PartnerApplication $application): bool
    {
        return $user->checkPermissionTo('Update:PartnerApplication')
            && $application->isPending()
            && ! $application->trashed();
    }

    public function delete(User $user, PartnerApplication $application): bool
    {
        return $user->checkPermissionTo('Delete:PartnerApplication');
    }

    public function restore(User $user, PartnerApplication $application): bool
    {
        return $user->checkPermissionTo('Restore:PartnerApplication');
    }

    public function forceDelete(User $user, PartnerApplication $application): bool
    {
        return $user->checkPermissionTo('ForceDelete:PartnerApplication');
    }

    /**
     * No bulk deletion, restoration or permanent deletion: Filament would allow a bulk action whose policy method
     * is missing, and each application is reviewed one at a time.
     */
    public function deleteAny(User $user): bool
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

    public function approve(User $user, PartnerApplication $application): bool
    {
        return $this->canDecide($user, $application);
    }

    public function reject(User $user, PartnerApplication $application): bool
    {
        return $this->canDecide($user, $application);
    }

    protected function canDecide(User $user, PartnerApplication $application): bool
    {
        return $user->checkPermissionTo('Approve:PartnerApplication')
            && $application->isPending()
            && ! $application->trashed();
    }
}
