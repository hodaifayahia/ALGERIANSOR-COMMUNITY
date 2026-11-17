<?php

namespace App\Policies;

use App\Models\ConversationParticipant;
use App\Models\User;

/**
 * Participation rows: a member sees their own; changes go through ConversationService.
 */
class ConversationParticipantPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ConversationParticipant $participant): bool
    {
        return $participant->user_id === (int) $user->getKey();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ConversationParticipant $participant): bool
    {
        return false;
    }

    public function delete(User $user, ConversationParticipant $participant): bool
    {
        return false;
    }
}
