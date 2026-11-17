<?php

namespace App\Policies;

use App\Models\MediaMention;
use App\Models\User;

/**
 * Media mentions (platform-level): CRUD by permission.
 */
class MediaMentionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:MediaMention');
    }

    public function view(User $user, MediaMention $mention): bool
    {
        return $user->checkPermissionTo('View:MediaMention');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:MediaMention');
    }

    public function update(User $user, MediaMention $mention): bool
    {
        return $user->checkPermissionTo('Update:MediaMention');
    }

    public function delete(User $user, MediaMention $mention): bool
    {
        return $user->checkPermissionTo('Delete:MediaMention');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:MediaMention');
    }
}
