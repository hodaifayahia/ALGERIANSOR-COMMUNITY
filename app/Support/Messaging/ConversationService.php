<?php

namespace App\Support\Messaging;

use App\Enums\ConversationType;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Conversations (Phases 5-6 contract §6, ADR P56-D): start a 1:1 or a group conversation, manage the group's title and
 * participants, leave, clear and read positions. The messaging rules (MessagingAccess::canStartWith) apply when a
 * conversation is started or someone is added; replying only needs active participation.
 *
 * A conversation belongs to the one institution of its participants (national administrators have none); a
 * conversation that spans institutions (only national administrators can start one) is shared (`institution_id` null).
 */
final class ConversationService
{
    public function __construct(private readonly MessagingAccess $access) {}

    /**
     * Reuses the pair's conversation (`direct_key`) and reactivates a participant who left.
     *
     * @throws MessagingException when the rules do not allow the pair or the member starts too many conversations
     */
    public function startDirect(User $from, User $to): Conversation
    {
        Gate::forUser($from)->authorize('create', Conversation::class);

        $key = Conversation::directKey($from, $to);
        $existing = Conversation::withoutInstitutionScope()->where('direct_key', $key)->first();

        if ($existing !== null && ($existing->participantFor($from)?->isActive() ?? false)
            && ($existing->participantFor($to)?->isActive() ?? false)) {
            return $existing;
        }

        if (! $this->access->canStartWith($from, $to)) {
            throw MessagingException::because('cannot_start');
        }

        if ($existing === null) {
            $this->hitLimit('conversations', $from);
        }

        try {
            return DB::transaction(function () use ($from, $to, $key, $existing): Conversation {
                $conversation = $existing ?? Conversation::query()->create([
                    'institution_id' => $this->commonInstitution([$from, $to]),
                    'type' => ConversationType::Direct,
                    'created_by' => $from->getKey(),
                    'direct_key' => $key,
                ]);

                foreach ([$from, $to] as $member) {
                    $this->activate($conversation, $member, false);
                }

                return $conversation->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            return Conversation::withoutInstitutionScope()->where('direct_key', $key)->firstOrFail();
        }
    }

    /**
     * Every member must pass canStartWith(); at most `asr.messaging.group_max_participants` (the owner included).
     *
     * @param  iterable<User>  $members
     *
     * @throws MessagingException
     */
    public function createGroup(User $owner, string $title, iterable $members): Conversation
    {
        Gate::forUser($owner)->authorize('create', Conversation::class);

        $title = $this->cleanTitle($title);
        $members = $this->uniqueOthers($owner, $members);

        if ($members === []) {
            throw MessagingException::because('members_required');
        }

        $this->assertCapacity(count($members) + 1);

        foreach ($members as $member) {
            if (! $this->access->canStartWith($owner, $member)) {
                throw MessagingException::because('cannot_add', ['name' => $member->display_name]);
            }
        }

        $this->hitLimit('conversations', $owner);

        return DB::transaction(function () use ($owner, $title, $members): Conversation {
            $conversation = Conversation::query()->create([
                'institution_id' => $this->commonInstitution([$owner, ...$members]),
                'type' => ConversationType::Group,
                'title' => $title,
                'created_by' => $owner->getKey(),
            ]);

            $this->activate($conversation, $owner, true);

            foreach ($members as $member) {
                $this->activate($conversation, $member, false);
            }

            return $conversation->refresh();
        });
    }

    public function rename(User $actor, Conversation $conversation, string $title): void
    {
        Gate::forUser($actor)->authorize('manage', $conversation);

        $conversation->update(['title' => $this->cleanTitle($title)]);
    }

    /**
     * Adds members (each must pass canStartWith() from the actor) and returns how many joined.
     *
     * @param  iterable<User>  $users
     *
     * @throws MessagingException
     */
    public function addParticipants(User $actor, Conversation $conversation, iterable $users): int
    {
        Gate::forUser($actor)->authorize('manage', $conversation);

        $activeIds = $conversation->activeParticipants()->pluck('user_id')->map(fn (mixed $id): int => (int) $id)->all();
        $newcomers = array_values(array_filter(
            $this->uniqueOthers($actor, $users),
            fn (User $user): bool => ! in_array((int) $user->getKey(), $activeIds, true),
        ));

        if ($newcomers === []) {
            return 0;
        }

        $this->assertCapacity(count($activeIds) + count($newcomers));

        foreach ($newcomers as $user) {
            if (! $this->access->canStartWith($actor, $user)) {
                throw MessagingException::because('cannot_add', ['name' => $user->display_name]);
            }
        }

        return DB::transaction(function () use ($conversation, $newcomers): int {
            foreach ($newcomers as $user) {
                $this->activate($conversation, $user, false);
            }

            $institutionId = $this->commonInstitution($conversation->users()->wherePivotNull('left_at')->get()->all());

            if ($institutionId !== $conversation->institution_id) {
                $conversation->update(['institution_id' => $institutionId]);
            }

            return count($newcomers);
        });
    }

    public function removeParticipant(User $actor, Conversation $conversation, User $user): void
    {
        Gate::forUser($actor)->authorize('manage', $conversation);

        if ((int) $actor->getKey() === (int) $user->getKey()) {
            throw MessagingException::because('cannot_remove_self');
        }

        $participant = $conversation->participantFor($user);

        if ($participant === null || ! $participant->isActive()) {
            return;
        }

        $participant->update(['left_at' => now(), 'is_admin' => false]);
    }

    /**
     * The last admin leaving promotes the oldest remaining member.
     */
    public function leave(User $user, Conversation $conversation): void
    {
        Gate::forUser($user)->authorize('leave', $conversation);

        DB::transaction(function () use ($user, $conversation): void {
            $participant = $conversation->participantFor($user);

            if ($participant === null) {
                return;
            }

            $participant->update(['left_at' => now(), 'is_admin' => false]);

            $remaining = ConversationParticipant::query()
                ->where('conversation_id', $conversation->getKey())
                ->active()
                ->orderBy('joined_at')
                ->orderBy('id')
                ->get();

            if ($remaining->isNotEmpty() && ! $remaining->contains('is_admin', true)) {
                $remaining->first()->update(['is_admin' => true]);
            }
        });
    }

    /**
     * Hides every message up to now for the member (`cleared_before_id` = the last message id).
     */
    public function clearForMe(User $user, Conversation $conversation): void
    {
        Gate::forUser($user)->authorize('view', $conversation);

        $lastId = (int) Message::withoutInstitutionScope()->withTrashed()->where('conversation_id', $conversation->getKey())->max('id');

        $conversation->participantFor($user)?->update([
            'cleared_before_id' => $lastId,
            'last_read_message_id' => $lastId,
        ]);
    }

    public function markRead(User $user, Conversation $conversation): void
    {
        $participant = $conversation->participantFor($user);

        if ($participant === null || ! $participant->isActive()) {
            return;
        }

        $lastId = (int) Message::withoutInstitutionScope()->withTrashed()->where('conversation_id', $conversation->getKey())->max('id');

        if ($lastId > (int) $participant->last_read_message_id) {
            $participant->update(['last_read_message_id' => $lastId]);
            app(ConversationQuery::class)->forgetUnread($user);
        }
    }

    private function activate(Conversation $conversation, User $user, bool $isAdmin): void
    {
        $participant = ConversationParticipant::query()->firstOrNew([
            'conversation_id' => $conversation->getKey(),
            'user_id' => $user->getKey(),
        ]);

        if ($participant->exists && $participant->isActive()) {
            return;
        }

        // A returning member does not see what was said while they were away.
        $lastId = (int) Message::withoutInstitutionScope()->withTrashed()->where('conversation_id', $conversation->getKey())->max('id');

        $participant->fill([
            'is_admin' => $isAdmin,
            'joined_at' => now(),
            'left_at' => null,
            'cleared_before_id' => $participant->exists ? $lastId : null,
            'last_read_message_id' => $lastId > 0 ? $lastId : null,
        ])->save();

        $conversation->unsetRelation('participants');
    }

    /**
     * @param  iterable<User>  $members
     * @return list<User>
     */
    private function uniqueOthers(User $owner, iterable $members): array
    {
        $unique = [];

        foreach ($members as $member) {
            if ((int) $member->getKey() !== (int) $owner->getKey()) {
                $unique[(int) $member->getKey()] = $member;
            }
        }

        return array_values($unique);
    }

    private function assertCapacity(int $count): void
    {
        $max = max(2, (int) config('asr.messaging.group_max_participants', 50));

        if ($count > $max) {
            throw MessagingException::because('group_full', ['count' => $max]);
        }
    }

    private function cleanTitle(string $title): string
    {
        $title = trim((string) preg_replace('/\s+/u', ' ', $title));

        if ($title === '') {
            throw MessagingException::because('title_required');
        }

        return Str::limit($title, max(1, (int) config('asr.messaging.title_max', 120)), '');
    }

    /**
     * @param  array<int, User>  $users
     */
    private function commonInstitution(array $users): ?int
    {
        $ids = array_values(array_unique(array_map(
            fn (User $user): int => (int) $user->institution_id,
            array_filter($users, fn (User $user): bool => $user->institution_id !== null),
        )));

        return count($ids) === 1 ? $ids[0] : null;
    }

    private function hitLimit(string $bucket, User $user): void
    {
        MessageService::throttle($bucket, $user);
    }
}
