<?php

namespace App\Policies;

use App\Models\Agreement;
use App\Models\User;
use App\Support\Campus\CampusParticipation;

/**
 * Agreements registry (Phase 8 contract §5.2, ADR P8-A/P8-C): platform-level, managed with `*:Agreement`;
 * institution administrators only view agreements linked to their institution; partners read their own
 * organisation's agreements (read-only, signed copy included) while the `agreements` module is on. Responsible
 * persons are internal (`Update:Agreement`).
 */
class AgreementPolicy
{
    public const string FEATURE = 'agreements';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Agreement');
    }

    public function view(User $user, Agreement $agreement): bool
    {
        if (! $user->checkPermissionTo('View:Agreement')) {
            return false;
        }

        return $user->canAccessAllInstitutions()
            || ($user->institution_id !== null && $agreement->institution_id === $user->institution_id);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Agreement');
    }

    public function update(User $user, Agreement $agreement): bool
    {
        return $user->checkPermissionTo('Update:Agreement');
    }

    public function delete(User $user, Agreement $agreement): bool
    {
        return $user->checkPermissionTo('Delete:Agreement');
    }

    public function restore(User $user, Agreement $agreement): bool
    {
        return $user->checkPermissionTo('Restore:Agreement');
    }

    public function forceDelete(User $user, Agreement $agreement): bool
    {
        return $user->checkPermissionTo('ForceDelete:Agreement');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Agreement');
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Set the ASR (primary) agreement.
     */
    public function markPrimary(User $user, Agreement $agreement): bool
    {
        return $user->checkPermissionTo('Update:Agreement') && ! $agreement->trashed();
    }

    /**
     * A partner reads the agreements of its own organisation (User::primaryOrganization(), as PartnerContext).
     */
    public function viewOwn(User $user, Agreement $agreement): bool
    {
        if (! CampusParticipation::featureOn(self::FEATURE) || ! $user->isPartner() || ! $user->isActive()) {
            return false;
        }

        $organizationId = $user->primaryOrganization()?->getKey();

        return $organizationId !== null && $agreement->organization_id === $organizationId;
    }

    public function downloadDocument(User $user, Agreement $agreement): bool
    {
        return $this->view($user, $agreement) || $this->viewOwn($user, $agreement);
    }

    public function viewResponsiblePersons(User $user, Agreement $agreement): bool
    {
        return $user->checkPermissionTo('Update:Agreement');
    }
}
