<?php

namespace App\Policies;

use App\Enums\AppReleaseStatus;
use App\Models\AppRelease;
use App\Models\User;

/**
 * APK releases (platform-level). Only drafts are deleted (published history stays); publishing needs an APK.
 */
class AppReleasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:AppRelease');
    }

    public function view(User $user, AppRelease $release): bool
    {
        return $user->checkPermissionTo('View:AppRelease');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:AppRelease');
    }

    public function update(User $user, AppRelease $release): bool
    {
        return $user->checkPermissionTo('Update:AppRelease');
    }

    public function delete(User $user, AppRelease $release): bool
    {
        return $user->checkPermissionTo('Delete:AppRelease') && $release->status === AppReleaseStatus::Draft;
    }

    /**
     * No bulk deletion (it would bypass the draft-only rule).
     */
    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function publish(User $user, AppRelease $release): bool
    {
        return $user->checkPermissionTo('Update:AppRelease')
            && in_array($release->status, [AppReleaseStatus::Draft, AppReleaseStatus::Withdrawn], true)
            && $release->hasApk();
    }

    public function withdraw(User $user, AppRelease $release): bool
    {
        return $user->checkPermissionTo('Update:AppRelease') && $release->status === AppReleaseStatus::Published;
    }
}
