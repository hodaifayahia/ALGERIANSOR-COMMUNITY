<?php

namespace App\Support\Community;

use App\Enums\FeedTab;
use App\Enums\PostType;
use App\Enums\ReactionType;
use App\Enums\SpaceAccess;
use App\Enums\SpaceMemberStatus;
use App\Models\Post;
use App\Models\Space;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Feed and space streams (Phase 4 contract §6). Every query applies the meaning of PostPolicy::view for participants
 * (a test compares both): the member's institution, a live space and author, spaces whose posts the member may read
 * (open spaces they are not banned from, plus their active memberships) and hidden posts only for their author and
 * the space's moderators. Non-participants (partners, administrators) get no rows: administrators moderate in /admin.
 */
final class FeedQuery
{
    public function __construct(private readonly CommunityAccess $access) {}

    /**
     * A feed tab: latest, popular this week (reactions + 2 × visible comments), the member's spaces, or saved posts.
     *
     * @return Builder<Post>
     */
    public function feed(User $viewer, FeedTab $tab, ?PostType $type = null): Builder
    {
        $query = $this->visibleTo($viewer)
            ->when($type !== null, fn (Builder $query): Builder => $query->where('posts.type', $type?->value));

        match ($tab) {
            FeedTab::Latest => null,
            FeedTab::Popular => $this->popular($query),
            FeedTab::MySpaces => $query->whereIn('posts.space_id', $this->access->memberSpaceIdsQuery($viewer)),
            FeedTab::Saved => $query->whereIn('posts.id', DB::table('bookmarks')
                ->select('bookmarks.post_id')
                ->where('bookmarks.user_id', $viewer->getKey())),
        };

        return $this->latestFirst($query);
    }

    /**
     * The posts of one space: pinned first (most recently pinned on top), then the latest.
     *
     * @return Builder<Post>
     */
    public function space(User $viewer, Space $space, ?PostType $type = null): Builder
    {
        $query = $this->visibleTo($viewer)
            ->where('posts.space_id', $space->getKey())
            ->when($type !== null, fn (Builder $query): Builder => $query->where('posts.type', $type?->value))
            ->orderByRaw('case when posts.pinned_at is null then 1 else 0 end')
            ->orderByDesc('posts.pinned_at');

        return $this->latestFirst($query);
    }

    /**
     * Everything a post card shows, without lazy loading: author (+ avatar), space, attachments, poll options with
     * their vote counts and the viewer's votes, counts per reaction type, visible comments, the viewer's reaction
     * and bookmark; then the viewer's memberships of those spaces are preloaded once the query runs.
     *
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public function withCardData(Builder $query, User $viewer): Builder
    {
        $viewerId = (int) $viewer->getKey();
        $morphClass = (new Post)->getMorphClass();

        if ($query->getQuery()->columns === null) {
            $query->select('posts.*');
        }

        $reactionCounts = [];

        foreach (ReactionType::cases() as $reactionType) {
            $reactionCounts['reactions as reactions_'.$reactionType->value.'_count'] = fn (Builder $query): Builder => $query->where('type', $reactionType->value);
        }

        $query
            ->with([
                'author.media',
                'space',
                'media' => fn ($query) => $query->where('collection_name', Post::ATTACHMENTS_COLLECTION),
                'pollOptions' => fn (HasMany $query) => $query
                    ->select('poll_options.*')
                    ->selectSub(
                        DB::table('poll_votes')->selectRaw('count(*)')->whereColumn('poll_votes.poll_option_id', 'poll_options.id'),
                        'votes_count',
                    )
                    ->selectSub(
                        DB::table('poll_votes')->selectRaw('count(*)')
                            ->whereColumn('poll_votes.poll_option_id', 'poll_options.id')
                            ->where('poll_votes.user_id', $viewerId),
                        'viewer_votes',
                    ),
            ])
            ->withCount([
                'reactions',
                ...$reactionCounts,
                'comments as visible_comments_count' => fn (Builder $query): Builder => $query->whereNull('comments.hidden_at'),
            ])
            ->selectSub(
                DB::table('reactions')->select('reactions.type')
                    ->where('reactions.reactable_type', $morphClass)
                    ->whereColumn('reactions.reactable_id', 'posts.id')
                    ->where('reactions.user_id', $viewerId)
                    ->limit(1),
                'viewer_reaction',
            )
            ->selectSub(
                DB::table('bookmarks')->selectRaw('count(*)')
                    ->whereColumn('bookmarks.post_id', 'posts.id')
                    ->where('bookmarks.user_id', $viewerId),
                'viewer_bookmarked',
            );

        $query->afterQuery(function ($posts) use ($viewer): void {
            $spaces = [];

            foreach ($posts as $post) {
                if ($post instanceof Post && $post->space !== null) {
                    $spaces[$post->space->getKey()] = $post->space;
                }
            }

            $this->access->preload($viewer, $spaces);
        });

        return $query;
    }

    /**
     * How many posts of the stream were published after the given moment (the "new posts" indicator).
     *
     * @param  Builder<Post>  $query
     */
    public function countNewerThan(Builder $query, CarbonInterface $since): int
    {
        return (clone $query)
            ->reorder()
            ->where('posts.created_at', '>', $since)
            ->count();
    }

    /**
     * The visibility rule of PostPolicy::view for a participant.
     *
     * @return Builder<Post>
     */
    public function visibleTo(User $viewer): Builder
    {
        $query = Post::query()->select('posts.*');

        if (! $this->access->canParticipate($viewer)) {
            return $query->whereRaw('1 = 0');
        }

        $viewerId = (int) $viewer->getKey();

        return $query
            ->where('posts.institution_id', $viewer->institution_id)
            ->whereHas('space')
            ->whereHas('author')
            ->where(fn (Builder $query): Builder => $query
                ->whereIn('posts.space_id', $this->openSpaceIdsQuery($viewer))
                ->orWhereIn('posts.space_id', $this->access->memberSpaceIdsQuery($viewer)))
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('posts.hidden_at')
                ->orWhere('posts.user_id', $viewerId)
                ->orWhereIn('posts.space_id', $this->access->moderatedSpaceIdsQuery($viewer)));
    }

    /**
     * Open spaces of the viewer's institution they are not banned from (sub-select).
     */
    private function openSpaceIdsQuery(User $viewer): QueryBuilder
    {
        return DB::table('spaces')
            ->select('spaces.id')
            ->whereNull('spaces.deleted_at')
            ->where('spaces.institution_id', $viewer->institution_id)
            ->where('spaces.access', SpaceAccess::Open->value)
            ->whereNotIn('spaces.id', DB::table('space_members')
                ->select('space_members.space_id')
                ->where('space_members.user_id', $viewer->getKey())
                ->where('space_members.status', SpaceMemberStatus::Banned->value));
    }

    /**
     * Popular this week: posts of the last `popular_window_days`, by reactions + 2 × visible comments.
     *
     * @param  Builder<Post>  $query
     */
    private function popular(Builder $query): void
    {
        $morphClass = (new Post)->getMorphClass();
        $days = max(1, (int) config('asr.community.popular_window_days', 7));

        $reactions = DB::table('reactions')->selectRaw('count(*)')
            ->where('reactions.reactable_type', $morphClass)
            ->whereColumn('reactions.reactable_id', 'posts.id');

        $comments = DB::table('comments')->selectRaw('count(*)')
            ->whereColumn('comments.post_id', 'posts.id')
            ->whereNull('comments.hidden_at')
            ->whereNull('comments.deleted_at');

        $query
            ->where('posts.created_at', '>=', now()->subDays($days))
            ->selectRaw('(('.$reactions->toSql().') + 2 * ('.$comments->toSql().')) as popularity_score', [
                ...$reactions->getBindings(),
                ...$comments->getBindings(),
            ])
            ->orderByDesc('popularity_score');
    }

    /**
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    private function latestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('posts.created_at')->orderByDesc('posts.id');
    }
}
