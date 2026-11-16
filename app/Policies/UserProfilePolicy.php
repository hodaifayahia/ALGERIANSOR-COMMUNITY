<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserProfile;
use App\Policies\Concerns\ChecksInstitution;

/**
 * A profile is part of its member's account: administrators manage it with the User permissions (within their
 * institution, national administrators everywhere), members view and update their own; a profile is removed only
 * with its account (FK cascadeOnDelete).
 */
class UserProfilePolicy
{
    use ChecksInstitution;

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:User');
    }

    public function view(User $user, UserProfile $profile): bool
    {
        return $profile->user()->is($user)
            || ($user->checkPermissionTo('View:User') && $this->sameInstitution($user, $profile));
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Update:User');
    }

    public function update(User $user, UserProfile $profile): bool
    {
        return $profile->user()->is($user)
            || ($user->checkPermissionTo('Update:User') && $this->sameInstitution($user, $profile));
    }

    public function delete(User $user, UserProfile $profile): bool
    {
        return false;
    }
}
