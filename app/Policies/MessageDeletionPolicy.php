<?php

namespace App\Policies;

use App\Models\MessageDeletion;
use App\Models\User;

/**
 * "Deleted for me" rows: a member sees their own; written by MessageService only.
 */
class MessageDeletionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, MessageDeletion $deletion): bool
    {
        return $deletion->user_id === (int) $user->getKey();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, MessageDeletion $deletion): bool
    {
        return false;
    }

    public function delete(User $user, MessageDeletion $deletion): bool
    {
        return false;
    }
}
