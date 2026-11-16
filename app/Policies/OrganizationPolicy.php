<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

/**
 * Partner organisations (ADR-044). A partner holds View/Update:Organization and acts on its own organisation only;
 * creating, deleting and restoring are administrative (partners never hold those permissions).
 */
class OrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Organization');
    }

    public function view(User $user, Organization $organization): bool
    {
        return $user->checkPermissionTo('View:Organization') && $this->isOwnOrNotPartner($user, $organization);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Organization');
    }

    public function update(User $user, Organization $organization): bool
    {
        return $user->checkPermissionTo('Update:Organization') && $this->isOwnOrNotPartner($user, $organization);
    }

    public function delete(User $user, Organization $organization): bool
    {
        return $user->checkPermissionTo('Delete:Organization');
    }

    public function restore(User $user, Organization $organization): bool
    {
        return $user->checkPermissionTo('Restore:Organization');
    }

    public function forceDelete(User $user, Organization $organization): bool
    {
        return $user->checkPermissionTo('ForceDelete:Organization');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Organization');
    }

    /**
     * No bulk restoration or permanent deletion (Filament would allow a bulk action whose policy method is missing).
     */
    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    protected function isOwnOrNotPartner(User $user, Organization $organization): bool
    {
        return ! $user->isPartner() || $organization->hasMember($user);
    }
}
