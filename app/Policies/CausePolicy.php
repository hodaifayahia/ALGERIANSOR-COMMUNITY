<?php

namespace App\Policies;

use App\Models\Cause;
use App\Models\User;

class CausePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Cause');
    }

    public function view(User $user, Cause $cause): bool
    {
        return $user->checkPermissionTo('View:Cause');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Cause');
    }

    public function update(User $user, Cause $cause): bool
    {
        return $user->checkPermissionTo('Update:Cause');
    }

    public function delete(User $user, Cause $cause): bool
    {
        return $user->checkPermissionTo('Delete:Cause');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Cause');
    }
}
