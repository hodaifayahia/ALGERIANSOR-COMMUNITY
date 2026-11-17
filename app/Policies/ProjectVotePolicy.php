<?php

namespace App\Policies;

use App\Models\ProjectVote;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Support votes of SRFP projects (Phase 7 contract §5.2): read like the project; written by ProjectVoting only.
 */
class ProjectVotePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Project');
    }

    public function view(User $user, ProjectVote $vote): bool
    {
        return $vote->project !== null && Gate::forUser($user)->allows('view', $vote->project);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ProjectVote $vote): bool
    {
        return false;
    }

    public function delete(User $user, ProjectVote $vote): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
