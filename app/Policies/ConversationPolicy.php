<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;
use App\Support\Messaging\MessagingAccess;

/**
 * Conversations (Phases 5-6 contract §5.3, ADR P56-B/D): no permission, only participation. Starting conversations
 * follows the MessagingAccess rules; inside a conversation, an active participant reads and writes (a 1:1 conversation
 * also needs the other participant still there and no block). Administrators never read conversations they are not in.
 */
class ConversationPolicy
{
    public function __construct(private readonly MessagingAccess $access) {}

    public function viewAny(User $user): bool
    {
        return $this->access->canUseMessaging($user);
    }

    /**
     * Active participants only.
     */
    public function view(User $user, Conversation $conversation): bool
    {
        return $user->isActive() && ($conversation->participantFor($user)?->isActive() ?? false);
    }

    public function create(User $user): bool
    {
        return $this->access->canUseMessaging($user);
    }

    /**
     * Writing: an active participant of a group, or of a 1:1 conversation whose other member is still there and
     * neither blocked the other.
     */
    public function send(User $user, Conversation $conversation): bool
    {
        if (! $this->view($user, $conversation)) {
            return false;
        }

        if ($conversation->isGroup()) {
            return true;
        }

        $other = $conversation->participants()
            ->where('user_id', '!=', $user->getKey())
            ->with('user')
            ->first();

        return $other !== null
            && $other->isActive()
            && $other->user !== null
            && ! $this->access->isBlocked($user, $other->user);
    }

    /**
     * Rename, add and remove participants: the group's admins.
     */
    public function manage(User $user, Conversation $conversation): bool
    {
        if (! $conversation->isGroup() || ! $user->isActive()) {
            return false;
        }

        $participant = $conversation->participantFor($user);

        return $participant !== null && $participant->isActive() && $participant->is_admin;
    }

    public function leave(User $user, Conversation $conversation): bool
    {
        return $conversation->isGroup() && $this->view($user, $conversation);
    }

    /**
     * Conversations change only through ConversationService.
     */
    public function update(User $user, Conversation $conversation): bool
    {
        return false;
    }

    public function delete(User $user, Conversation $conversation): bool
    {
        return false;
    }

    public function restore(User $user, Conversation $conversation): bool
    {
        return false;
    }

    public function forceDelete(User $user, Conversation $conversation): bool
    {
        return false;
    }
}
