<?php

namespace App\Policies;

use App\Enums\MemberType;
use App\Models\User;

/**
 * Permission checks (config/asr-permissions.php) plus business rules that also bind administrators:
 * every record method needs User::canManageAccountOf() (national administrators manage everyone; institution
 * administrators manage the non-administrator members of their own institution, and themselves; nobody but a
 * national administrator manages a national administrator); nobody deletes, force-deletes or impersonates
 * themselves; administrators cannot be impersonated; only pending accounts can be approved; only students can be
 * graduated and only alumni reverted.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:User');
    }

    public function view(User $user, User $model): bool
    {
        return $user->checkPermissionTo('View:User') && $user->canManageAccountOf($model);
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
     * Bulk actions authorise each record (authorizeIndividualRecords()); this only checks the permission.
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
            && $user->canManageAccountOf($model)
            && $model->isPending()
            && ! $model->trashed();
    }

    /**
     * Sign in as another member for support. Never yourself, never an administrator, only active accounts.
     */
    public function impersonate(User $user, User $model): bool
    {
        return $user->checkPermissionTo('Impersonate:User')
            && $user->canManageAccountOf($model)
            && ! $user->is($model)
            && $model->canBeImpersonated();
    }

    /**
     * Graduate a student (member type student, not deleted): alumni status, history kept (ADR-045).
     */
    public function graduate(User $user, User $model): bool
    {
        if (! $user->checkPermissionTo('Graduate:User') || ! $user->canManageAccountOf($model) || $model->trashed()) {
            return false;
        }

        $model->loadMissing('profile');

        return $model->profile?->member_type === MemberType::Student;
    }

    /**
     * Revert a graduation (alumni only).
     */
    public function revertGraduation(User $user, User $model): bool
    {
        return $user->checkPermissionTo('Graduate:User')
            && $user->canManageAccountOf($model)
            && $model->isAlumni();
    }

    /**
     * Phase 1 rule (an administrator's account is managed by administrators only) plus the institution rules of
     * User::canManageAccountOf().
     */
    protected static function mayManage(User $user, User $model): bool
    {
        return ($user->isAdmin() || ! $model->isAdmin()) && $user->canManageAccountOf($model);
    }
}
