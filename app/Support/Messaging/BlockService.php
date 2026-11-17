<?php

namespace App\Support\Messaging;

use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Support\Collection;

/**
 * Member blocks (Phases 5-6 contract §6). A block works both ways: neither member can start a conversation with the
 * other or write in their 1:1 conversation; group conversations are unaffected. Clears MessagingAccess's memo.
 */
final class BlockService
{
    public function __construct(private readonly MessagingAccess $access) {}

    /**
     * @throws MessagingException when the member blocks themselves or cannot use messaging
     */
    public function block(User $blocker, User $blocked): void
    {
        if ((int) $blocker->getKey() === (int) $blocked->getKey() || ! $this->access->canUseMessaging($blocker)) {
            throw MessagingException::because('cannot_block');
        }

        UserBlock::query()->firstOrCreate([
            'blocker_id' => $blocker->getKey(),
            'blocked_id' => $blocked->getKey(),
        ]);

        $this->access->forget();
    }

    public function unblock(User $blocker, User $blocked): void
    {
        UserBlock::query()
            ->where('blocker_id', $blocker->getKey())
            ->where('blocked_id', $blocked->getKey())
            ->delete();

        $this->access->forget();
    }

    /**
     * The members this member blocked, by name.
     *
     * @return Collection<int, User>
     */
    public function blockedBy(User $blocker): Collection
    {
        return User::query()
            ->withoutGlobalScope(InstitutionScope::class)
            ->whereIn('id', UserBlock::query()->select('blocked_id')->where('blocker_id', $blocker->getKey()))
            ->orderBy('name')
            ->get()
            ->toBase();
    }

    public function hasBlocked(User $blocker, User $blocked): bool
    {
        return UserBlock::query()
            ->where('blocker_id', $blocker->getKey())
            ->where('blocked_id', $blocked->getKey())
            ->exists();
    }
}
