<?php

namespace App\Filament\Shared\Community\Concerns;

use App\Models\Post;
use App\Support\Community\FeedQuery;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Throwable;

/**
 * A stream of post cards with "Load more" and the polled "new posts" indicator (Phase 4 contract §8.1, ADR P4-F):
 * used by the feed and space pages. The stream shows posts published up to `$loadedAt`; newer ones are only
 * counted (a renderless call every `new_posts_poll_seconds`) until the member asks to see them.
 *
 * Pages using it must also use InteractsWithPostCards (the cards' actions and cache) and implement postStreamQuery()
 * (FeedQuery::feed() or space()).
 */
trait HasPostStream
{
    public int $perPage = 15;

    /**
     * When the stream was loaded (ISO 8601): newer posts are counted, not shown, until the member asks.
     */
    #[Locked]
    public ?string $loadedAt = null;

    /**
     * The stream of this request, memoised: [posts, has more].
     *
     * @var array{0: Collection<int, Post>, 1: bool}|null
     */
    protected ?array $postStreamCache = null;

    /**
     * The visible posts of the stream, before ordering limits.
     *
     * @return Builder<Post>
     */
    abstract protected function postStreamQuery(): Builder;

    public function mountHasPostStream(): void
    {
        $this->resetPostStream();
    }

    /**
     * The cards to show: up to `$perPage` posts published until `$loadedAt`, with their card data.
     *
     * @return Collection<int, Post>
     */
    public function postStream(): Collection
    {
        return $this->loadPostStream()[0];
    }

    public function hasMorePosts(): bool
    {
        return $this->loadPostStream()[1];
    }

    public function loadMore(): void
    {
        $step = max(1, (int) config('asr.community.per_page', 15));

        $this->perPage = min($this->clampedPerPage() + $step, $this->maxPerPage());
        $this->postStreamCache = null;
    }

    /**
     * How many posts were published since the stream was loaded (no re-render).
     */
    #[Renderless]
    public function newPostsCount(): int
    {
        return app(FeedQuery::class)->countNewerThan($this->postStreamQuery(), $this->streamLoadedAt());
    }

    public function showNewPosts(): void
    {
        $this->resetPostStream();
    }

    protected function resetPostStream(): void
    {
        $this->perPage = max(1, (int) config('asr.community.per_page', 15));
        $this->loadedAt = now()->toIso8601String();
        $this->postStreamCache = null;
    }

    protected function streamLoadedAt(): CarbonImmutable
    {
        try {
            $loadedAt = $this->loadedAt !== null ? CarbonImmutable::parse($this->loadedAt) : null;
        } catch (Throwable) {
            $loadedAt = null;
        }

        if ($loadedAt === null || $loadedAt->isFuture()) {
            $loadedAt = CarbonImmutable::now();
            $this->loadedAt = $loadedAt->toIso8601String();
        }

        return $loadedAt;
    }

    /**
     * @return array{0: Collection<int, Post>, 1: bool}
     */
    protected function loadPostStream(): array
    {
        if ($this->postStreamCache !== null) {
            return $this->postStreamCache;
        }

        $limit = $this->clampedPerPage();
        $feed = app(FeedQuery::class);

        $posts = $feed->withCardData($this->postStreamQuery(), $this->getMember())
            ->where('posts.created_at', '<=', $this->streamLoadedAt())
            ->limit($limit + 1)
            ->get();

        $hasMore = $posts->count() > $limit;
        $posts = $posts->take($limit)->values();

        $this->rememberCardPosts($posts);

        return $this->postStreamCache = [$posts->toBase(), $hasMore];
    }

    protected function clampedPerPage(): int
    {
        return max(1, min($this->perPage, $this->maxPerPage()));
    }

    protected function maxPerPage(): int
    {
        return max(1, (int) config('asr.community.max_per_page', 150));
    }
}
