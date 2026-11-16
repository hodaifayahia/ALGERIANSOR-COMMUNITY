<?php

namespace App\Policies;

use App\Models\User;

/**
 * Permission checks (config/asr-permissions.php) plus business rules that also bind administrators:
 * nobody deletes, force-deletes or impersonates themselves; administrators cannot be impersonated;
 * only pending accounts can be approved; only administrators update, suspend, delete or restore an
 * administrator's account (members given the User permissions in the role editor cannot).
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:User');
    }

    public function view(User $user, User $model): bool
    {
        return $user->checkPermissionTo('View:User');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:User');
    }

    public function update(User $user, User $model): bool
    {
        return $user->checkPermissionTo('Update:User') && self::mayManage($user, $model);
    }

    public function delete(User $user, User $model): bool
    {
        return $user->checkPermissionTo('Delete:User') && ! $user->is($model) && self::mayManage($user, $model);
    }

    public function restore(User $user, User $model): bool
    {
        return $user->checkPermissionTo('Restore:User') && self::mayManage($user, $model);
    }

    public function forceDelete(User $user, User $model): bool
    {
        return $user->checkPermissionTo('ForceDelete:User') && ! $user->is($model) && self::mayManage($user, $model);
    }

    /**
     * Bulk actions cannot check each record: exclude the acting user from bulk deletions.
     */
    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:User');
    }

    public function restoreAny(User $user): bool
    {
        return $user->checkPermissionTo('RestoreAny:User');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->checkPermissionTo('ForceDeleteAny:User');
    }

    /**
     * Approve a pending account (teachers, staff when approval is required).
     */
    public function approve(User $user, User $model): bool
    {
        return $user->checkPermissionTo('Approve:User')
            && $model->isPending()
            && ! $model->trashed();
    }

    /**
     * Sign in as another member for support. Never yourself, never an administrator, only active accounts.
     */
    public function impersonate(User $user, User $model): bool
    {
        return $user->checkPermissionTo('Impersonate:User')
            && ! $user->is($model)
            && $model->canBeImpersonated();
    }

    /**
     * An administrator's account is managed by administrators only.
     */
    protected static function mayManage(User $user, User $model): bool
    {
        return $user->isAdmin() || ! $model->isAdmin();
    }
}
