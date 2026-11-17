<?php

namespace App\Policies;

use App\Models\ProjectMember;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Team rows of SRFP projects (Phase 7 contract §5.2): read like the project; written by ProjectService only.
 */
class ProjectMemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Project');
    }

    public function view(User $user, ProjectMember $member): bool
    {
        return $member->project !== null && Gate::forUser($user)->allows('view', $member->project);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ProjectMember $member): bool
    {
        return false;
    }

    public function delete(User $user, ProjectMember $member): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
