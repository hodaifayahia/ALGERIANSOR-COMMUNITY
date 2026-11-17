<?php

namespace App\Policies;

use App\Models\PublicPage;
use App\Models\User;

/**
 * Public pages are platform-level (ADR P3-L): access is purely by permission, institution admins hold none. Pages are
 * seeded per PublicPageKey, so nobody creates or deletes them.
 */
class PublicPagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:PublicPage');
    }

    public function view(User $user, PublicPage $page): bool
    {
        return $user->checkPermissionTo('View:PublicPage');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, PublicPage $page): bool
    {
        return $user->checkPermissionTo('Update:PublicPage');
    }

    public function delete(User $user, PublicPage $page): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
