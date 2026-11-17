<?php

namespace App\Policies;

use App\Models\NewsPost;
use App\Models\User;

/**
 * News posts (Phase 8 contract §5.2): platform-level public content managed with `*:NewsPost` by administrators and
 * the media cell (which holds everything but ForceDelete:NewsPost).
 */
class NewsPostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:NewsPost');
    }

    public function view(User $user, NewsPost $post): bool
    {
        return $user->checkPermissionTo('View:NewsPost');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:NewsPost');
    }

    public function update(User $user, NewsPost $post): bool
    {
        return $user->checkPermissionTo('Update:NewsPost');
    }

    /**
     * Publish now / unpublish.
     */
    public function publish(User $user, NewsPost $post): bool
    {
        return $user->checkPermissionTo('Update:NewsPost') && ! $post->trashed();
    }

    public function delete(User $user, NewsPost $post): bool
    {
        return $user->checkPermissionTo('Delete:NewsPost');
    }

    public function restore(User $user, NewsPost $post): bool
    {
        return $user->checkPermissionTo('Restore:NewsPost');
    }

    public function forceDelete(User $user, NewsPost $post): bool
    {
        return $user->checkPermissionTo('ForceDelete:NewsPost');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:NewsPost');
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
