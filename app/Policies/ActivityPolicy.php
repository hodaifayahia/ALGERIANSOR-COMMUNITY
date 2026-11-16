<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\User;

/**
 * The audit trail is read-only for everyone. Institution administrators see their institution's entries only;
 * entries without an institution (platform-level) are national-only.
 */
class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Activity');
    }

    public function view(User $user, Activity $activity): bool
    {
        return $user->checkPermissionTo('View:Activity')
            && ($user->canAccessAllInstitutions()
                || ($activity->institution_id !== null && (int) $activity->institution_id === $user->institution_id));
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Activity $activity): bool
    {
        return false;
    }

    public function delete(User $user, Activity $activity): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
