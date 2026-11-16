<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Institution rules of the policies (ADR-041/042): national administrators act on every institution, everyone else
 * only on records of their own institution.
 */
trait ChecksInstitution
{
    /**
     * National, or the record belongs to the user's institution.
     */
    protected function sameInstitution(User $user, Model $model): bool
    {
        if ($user->canAccessAllInstitutions()) {
            return true;
        }

        $institutionId = $model->getAttribute('institution_id');

        return $user->institution_id !== null
            && $institutionId !== null
            && (int) $institutionId === $user->institution_id;
    }

    /**
     * Shared records (null institution) are national-only; others follow sameInstitution().
     */
    protected function canManageShared(User $user, Model $model): bool
    {
        return $model->getAttribute('institution_id') === null
            ? $user->canAccessAllInstitutions()
            : $this->sameInstitution($user, $model);
    }
}
