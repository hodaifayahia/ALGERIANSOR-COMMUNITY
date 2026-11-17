<?php

namespace App\Policies;

use App\Models\ContactMessage;
use App\Models\User;

/**
 * Contact messages (platform-level personal data): national administrators only by default. Messages are created
 * by the public form only.
 */
class ContactMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:ContactMessage');
    }

    public function view(User $user, ContactMessage $message): bool
    {
        return $user->checkPermissionTo('View:ContactMessage');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ContactMessage $message): bool
    {
        return $user->checkPermissionTo('Update:ContactMessage');
    }

    public function delete(User $user, ContactMessage $message): bool
    {
        return $user->checkPermissionTo('Delete:ContactMessage');
    }

    public function restore(User $user, ContactMessage $message): bool
    {
        return $user->checkPermissionTo('Restore:ContactMessage');
    }

    public function forceDelete(User $user, ContactMessage $message): bool
    {
        return $user->checkPermissionTo('ForceDelete:ContactMessage');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:ContactMessage');
    }

    public function restoreAny(User $user): bool
    {
        return $user->checkPermissionTo('RestoreAny:ContactMessage');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->checkPermissionTo('ForceDeleteAny:ContactMessage');
    }
}
