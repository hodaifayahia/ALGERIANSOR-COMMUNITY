<?php

namespace App\Policies;

use App\Models\SiteImage;
use App\Models\User;

/**
 * Site images: one row per catalogue key (seeded), so they are only viewed and updated (upload, alt, reset).
 */
class SiteImagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:SiteImage');
    }

    public function view(User $user, SiteImage $image): bool
    {
        return $user->checkPermissionTo('View:SiteImage');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SiteImage $image): bool
    {
        return $user->checkPermissionTo('Update:SiteImage');
    }

    public function delete(User $user, SiteImage $image): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
