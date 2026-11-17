<?php

namespace App\Support\Messaging;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads of the messages page (Phases 5-6 contract §6): inbox, thread pages and unread counts.
 *
 * A message is unread for a member when someone else wrote it after the member's `last_read_message_id`, it is still
 * visible to them (not cleared, not deleted for them) and it was not deleted for everyone. Access to messages follows
 * participation, so thread reads ignore the institution scope of messages (a shared conversation can hold messages of
 * several institutions).
 */
final class ConversationQuery
{
    private const string MEMO_ATTRIBUTE = 'asr.messaging.unread_conversations';

    /**
     * The member's active conversations, latest activity first, with latestMessage and users eager-loaded, and the
     * member's unread count (`unread_count`).
     *
     * @return Builder<Conversation>
     */
    public function inbox(User $user, ?string $search = null): Builder
    {
        $userId = (int) $user->getKey();

        $query = Conversation::query()
            ->select('conversations.*')
            ->join('conversation_participants as me', function (JoinClause $join) use ($userId): void {
                $join->on('me.conversation_id', '=', 'conversations.id')
                    ->where('me.user_id', $userId)
                    ->whereNull('me.left_at');
            })
            ->selectSub($this->unreadMessages(DB::table('messages as um'), $userId)->selectRaw('count(*)'), 'unread_count')
            ->with([
                'latestMessage' => fn (HasOne $relation) => $this->latestVisibleMessage($relation, $userId),
                'users' => fn (BelongsToMany $relation) => $relation->wherePivotNull('left_at'),
                'participants',
            ])
            ->orderByRaw('coalesce(conversations.last_message_at, conversations.created_at) desc')
            ->orderByDesc('conversations.id');

        $search = trim((string) $search);

        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

            $query->where(function (Builder $query) use ($like, $userId): void {
                $query->where('conversations.title', 'like', $like)
                    ->orWhereExists(function (QueryBuilder $members) use ($like, $userId): void {
                        $members->selectRaw('1')
                            ->from('conversation_participants as other')
                            ->join('users', 'users.id', '=', 'other.user_id')
                            ->whereColumn('other.conversation_id', 'conversations.id')
                            ->where('other.user_id', '!=', $userId)
                            ->where(fn (QueryBuilder $names) => $names->where('users.name', 'like', $like)->orWhere('users.name_ar', 'like', $like));
                    });
            });
        }

        return $query;
    }

    /**
     * One page (`asr.messaging.page_size`) of visible messages before `$beforeId`, ascending. Messages deleted for
     * everyone stay in place (their placeholder is shown).
     *
     * @return Collection<int, Message>
     */
    public function thread(User $user, Conversation $conversation, ?int $beforeId = null): Collection
    {
        return Message::withoutInstitutionScope()
            ->withTrashed()
            ->where('conversation_id', $conversation->getKey())
            ->visibleTo($user)
            ->when($beforeId !== null, fn (Builder $query) => $query->where('messages.id', '<', $beforeId))
            ->with(['sender', 'media'])
            ->orderByDesc('messages.id')
            ->limit(max(1, (int) config('asr.messaging.page_size', 30)))
            ->get()
            ->reverse()
            ->values()
            ->toBase();
    }

    public function unreadCount(User $user, Conversation $conversation): int
    {
        $userId = (int) $user->getKey();

        return (int) $this->unreadMessages(DB::table('messages as um'), $userId)
            ->join('conversation_participants as me', function (JoinClause $join) use ($userId): void {
                $join->on('me.conversation_id', '=', 'um.conversation_id')
                    ->where('me.user_id', $userId)
                    ->whereNull('me.left_at');
            })
            ->where('um.conversation_id', $conversation->getKey())
            ->count();
    }

    /**
     * Conversations with unread messages (navigation badge), memoised per request.
     */
    public function unreadConversationCount(User $user): int
    {
        $attributes = request()->attributes;
        $key = self::MEMO_ATTRIBUTE.'.'.$user->getKey();

        if (! $attributes->has($key)) {
            $userId = (int) $user->getKey();

            $attributes->set($key, (int) DB::table('conversation_participants as me')
                ->where('me.user_id', $userId)
                ->whereNull('me.left_at')
                ->whereExists(fn (QueryBuilder $query) => $this->unreadMessages($query->from('messages as um'), $userId)->selectRaw('1'))
                ->count());
        }

        return (int) $attributes->get($key);
    }

    /**
     * Drops the memoised badge count (after reading a conversation).
     */
    public function forgetUnread(User $user): void
    {
        request()->attributes->remove(self::MEMO_ATTRIBUTE.'.'.$user->getKey());
    }

    /**
     * Inbox preview (Phase 9 contract §7.6.5): the latest message the member still sees. The `latestOfMany` aggregate
     * runs in its own sub-query, so the "deleted for me" exclusion is added there (one eager query, constant count).
     *
     * @param  HasOne<Message, Conversation>  $relation
     * @return HasOne<Message, Conversation>
     */
    private function latestVisibleMessage(HasOne $relation, int $userId): HasOne
    {
        $relation->withoutGlobalScope(InstitutionScope::class)->withTrashed();

        $relation->getOneOfManySubQuery()
            ?->withoutGlobalScopes([InstitutionScope::class, SoftDeletingScope::class])
            ->whereNotExists(function (QueryBuilder $deletions) use ($userId): void {
                $deletions->selectRaw('1')
                    ->from('message_deletions')
                    ->whereColumn('message_deletions.message_id', 'messages.id')
                    ->where('message_deletions.user_id', $userId);
            });

        return $relation;
    }

    /**
     * Unread messages `um` of the conversation of the participant row `me` (correlated).
     */
    private function unreadMessages(QueryBuilder $query, int $userId): QueryBuilder
    {
        return $query
            ->whereColumn('um.conversation_id', 'me.conversation_id')
            ->whereNull('um.deleted_at')
            ->where(fn (QueryBuilder $sender) => $sender->whereNull('um.user_id')->orWhere('um.user_id', '!=', $userId))
            ->whereRaw('um.id > coalesce(me.last_read_message_id, 0)')
            ->whereRaw('um.id > coalesce(me.cleared_before_id, 0)')
            ->whereNotExists(function (QueryBuilder $deletions) use ($userId): void {
                $deletions->selectRaw('1')
                    ->from('message_deletions')
                    ->whereColumn('message_deletions.message_id', 'um.id')
                    ->where('message_deletions.user_id', $userId);
            });
    }
}
