<?php

namespace App\Policies;

use App\Models\Certificate;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;

/**
 * Certificates (Phase 8 contract §5.2, ADR P8-K): holders view and print their own; administrators issue
 * (`Create:Certificate`), view and revoke certificates of their institution (every institution when national).
 * Certificates are never edited or deleted (purge force-deletes them).
 */
class CertificatePolicy
{
    use ChecksInstitution;

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Certificate');
    }

    public function view(User $user, Certificate $certificate): bool
    {
        if ($certificate->user_id === $user->getKey()) {
            return true;
        }

        return $user->checkPermissionTo('View:Certificate') && $this->sameInstitution($user, $certificate);
    }

    public function print(User $user, Certificate $certificate): bool
    {
        return $this->view($user, $certificate);
    }

    /**
     * Issue certificates (bulk or manual); each holder is checked by CertificateIssuer.
     */
    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Certificate');
    }

    public function revoke(User $user, Certificate $certificate): bool
    {
        return $user->checkPermissionTo('Revoke:Certificate')
            && $this->sameInstitution($user, $certificate)
            && ! $certificate->isRevoked();
    }

    public function update(User $user, Certificate $certificate): bool
    {
        return false;
    }

    public function delete(User $user, Certificate $certificate): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
