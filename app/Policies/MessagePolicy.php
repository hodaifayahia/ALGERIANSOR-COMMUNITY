<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;
use Illuminate\Support\Facades\Gate;

/**
 * Messages (Phases 5-6 contract §5.3, ADR P56-E/F): participants see the messages they have not deleted or cleared;
 * senders edit within the window and delete for everyone; anyone else reports. Administrators holding
 * Resolve:ContentReport remove a reported message of their institution without seeing the conversation.
 */
class MessagePolicy
{
    use ChecksInstitution;

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, Message $message): bool
    {
        $conversation = $this->conversation($message);

        return $conversation !== null
            && Gate::forUser($user)->allows('view', $conversation)
            && Message::query()->withTrashed()->whereKey($message->getKey())->visibleTo($user)->exists();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Message $message): bool
    {
        $conversation = $this->conversation($message);

        return $message->isEditableBy($user)
            && $conversation !== null
            && Gate::forUser($user)->allows('send', $conversation);
    }

    public function deleteForEveryone(User $user, Message $message): bool
    {
        return $this->isSender($user, $message) && ! $message->trashed() && $user->isActive();
    }

    public function deleteForMe(User $user, Message $message): bool
    {
        return $this->view($user, $message);
    }

    public function report(User $user, Message $message): bool
    {
        return ! $this->isSender($user, $message) && ! $message->trashed() && $this->view($user, $message);
    }

    /**
     * Removal of a reported message from the report queue.
     */
    public function adminRemove(User $user, Message $message): bool
    {
        return $user->checkPermissionTo('Resolve:ContentReport') && $this->sameInstitution($user, $message);
    }

    public function delete(User $user, Message $message): bool
    {
        return false;
    }

    public function restore(User $user, Message $message): bool
    {
        return false;
    }

    public function forceDelete(User $user, Message $message): bool
    {
        return false;
    }

    private function isSender(User $user, Message $message): bool
    {
        return $message->user_id !== null && $message->user_id === (int) $user->getKey();
    }

    private function conversation(Message $message): ?Conversation
    {
        return $message->conversation;
    }
}
