<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserProfile;

/**
 * A profile is part of its member's account: administrators manage it with the User permissions,
 * members view and update their own; a profile is removed only with its account (FK cascadeOnDelete).
 */
class UserProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:User');
    }

    public function view(User $user, UserProfile $profile): bool
    {
        return $profile->user()->is($user) || $user->checkPermissionTo('View:User');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Update:User');
    }

    public function update(User $user, UserProfile $profile): bool
    {
        return $profile->user()->is($user) || $user->checkPermissionTo('Update:User');
    }

    public function delete(User $user, UserProfile $profile): bool
    {
        return false;
    }
}
