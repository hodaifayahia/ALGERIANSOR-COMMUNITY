<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Reactions are visible with their post or comment; they are written only through PostInteractions.
 */
class ReactionPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Reaction $reaction): bool
    {
        $reactable = $reaction->reactable;

        return ($reactable instanceof Post || $reactable instanceof Comment)
            && Gate::forUser($user)->allows('view', $reactable);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Reaction $reaction): bool
    {
        return false;
    }

    public function delete(User $user, Reaction $reaction): bool
    {
        return false;
    }
}
