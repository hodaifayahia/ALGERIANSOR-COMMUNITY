<?php

namespace App\Policies;

use App\Models\PollOption;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Poll options are visible with their post; they are written only through PostService.
 */
class PollOptionPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, PollOption $option): bool
    {
        $post = $option->post;

        return $post !== null && Gate::forUser($user)->allows('view', $post);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, PollOption $option): bool
    {
        return false;
    }

    public function delete(User $user, PollOption $option): bool
    {
        return false;
    }
}
