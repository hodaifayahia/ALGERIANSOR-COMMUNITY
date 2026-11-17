<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserBlock;

/**
 * Blocks: a member sees the blocks they made; written by BlockService only.
 */
class UserBlockPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, UserBlock $block): bool
    {
        return $block->blocker_id === (int) $user->getKey();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, UserBlock $block): bool
    {
        return false;
    }

    public function delete(User $user, UserBlock $block): bool
    {
        return false;
    }
}
