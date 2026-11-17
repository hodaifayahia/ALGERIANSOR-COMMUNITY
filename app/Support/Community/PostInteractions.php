<?php

namespace App\Support\Community;

use App\Enums\PostType;
use App\Enums\ReactionType;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Reactions, bookmarks and poll votes (Phase 4 contract §6, ADR P4-I). One reaction per member per post or comment;
 * votes are anonymous and can be changed until the poll closes.
 */
final class PostInteractions
{
    public function __construct(private readonly CommunityRateLimits $rateLimits) {}

    /**
     * Reacting again with the same type removes the reaction; returns the member's reaction afterwards.
     *
     * @throws CommunityException
     */
    public function react(User $user, Post|Comment $target, ReactionType $type): ?ReactionType
    {
        Gate::forUser($user)->authorize('react', $target);
        $this->rateLimits->hit('reactions', $user);

        return DB::transaction(function () use ($user, $target, $type): ?ReactionType {
            $reaction = Reaction::query()
                ->where('reactable_type', $target->getMorphClass())
                ->where('reactable_id', $target->getKey())
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if ($reaction?->type === $type) {
                $reaction->delete();

                return null;
            }

            if ($reaction !== null) {
                $reaction->update(['type' => $type]);

                return $type;
            }

            Reaction::query()->create([
                'user_id' => $user->getKey(),
                'reactable_type' => $target->getMorphClass(),
                'reactable_id' => $target->getKey(),
                'type' => $type,
            ]);

            return $type;
        });
    }

    /**
     * Saves or unsaves the post; returns whether it is saved afterwards.
     */
    public function toggleBookmark(User $user, Post $post): bool
    {
        Gate::forUser($user)->authorize('bookmark', $post);

        $changes = $post->bookmarkers()->toggle([$user->getKey()]);

        return in_array($user->getKey(), $changes['attached'], false);
    }

    /**
     * Replaces the member's votes: one option, or several when the poll allows it.
     *
     * @param  list<int>  $optionIds
     *
     * @throws CommunityException
     */
    public function vote(User $user, Post $post, array $optionIds): void
    {
        if ($post->type === PostType::Poll && ! $post->pollIsOpen() && Gate::forUser($user)->allows('view', $post)) {
            throw CommunityException::because('poll_closed');
        }

        Gate::forUser($user)->authorize('vote', $post);

        $ids = array_values(array_unique(array_map(intval(...), array_filter($optionIds, is_numeric(...)))));
        $valid = $post->pollOptions()->whereIn('id', $ids)->pluck('id')->map(intval(...))->all();

        if ($ids === [] || count($valid) !== count($ids) || (! $post->poll_allows_multiple && count($ids) > 1)) {
            throw new CommunityException(__('posts.errors.invalid_vote'));
        }

        DB::transaction(function () use ($user, $post, $valid): void {
            DB::table('poll_votes')
                ->where('post_id', $post->getKey())
                ->where('user_id', $user->getKey())
                ->delete();

            $now = now();

            DB::table('poll_votes')->insert(array_map(fn (int $optionId): array => [
                'post_id' => $post->getKey(),
                'poll_option_id' => $optionId,
                'user_id' => $user->getKey(),
                'created_at' => $now,
            ], $valid));
        });
    }
}
