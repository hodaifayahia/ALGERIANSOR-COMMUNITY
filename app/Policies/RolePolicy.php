<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use Spatie\Permission\Models\Role as RoleModel;

/**
 * Shield's role resource (Spatie\Permission\Models\Role).
 *
 * The system roles of App\Enums\Role (admin, institution_admin, teacher, student, partner, media_cell) cannot be
 * deleted, singly or in bulk,
 * and the admin role cannot be edited: it always holds every permission (RolesAndPermissionsSeeder
 * keeps it in sync). Their names and guards are locked by AppServiceProvider::protectSystemRoles().
 */
class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Role');
    }

    public function view(User $user, RoleModel $role): bool
    {
        return $user->checkPermissionTo('View:Role');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Role');
    }

    public function update(User $user, RoleModel $role): bool
    {
        return $user->checkPermissionTo('Update:Role') && $role->name !== Role::Admin->value;
    }

    public function delete(User $user, RoleModel $role): bool
    {
        return $user->checkPermissionTo('Delete:Role') && Role::tryFrom($role->name) === null;
    }

    /**
     * Roles are never deleted in bulk: Shield's DeleteBulkAction is authorized with this method only
     * (it does not check each record), and Filament allows the action when the method is missing,
     * which would bypass the system-role rule of delete(). Custom roles are deleted one at a time.
     */
    public function deleteAny(User $user): bool
    {
        return false;
    }
}
