<?php

namespace App\Policies;

use App\Models\FaqItem;
use App\Models\User;

/**
 * FAQ items (platform-level): CRUD by permission.
 */
class FaqItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:FaqItem');
    }

    public function view(User $user, FaqItem $item): bool
    {
        return $user->checkPermissionTo('View:FaqItem');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:FaqItem');
    }

    public function update(User $user, FaqItem $item): bool
    {
        return $user->checkPermissionTo('Update:FaqItem');
    }

    public function reorder(User $user): bool
    {
        return $user->checkPermissionTo('Update:FaqItem');
    }

    public function delete(User $user, FaqItem $item): bool
    {
        return $user->checkPermissionTo('Delete:FaqItem');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:FaqItem');
    }
}
