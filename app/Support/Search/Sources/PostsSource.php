<?php

namespace App\Support\Search\Sources;

use App\Enums\SearchType;
use App\Filament\Admin\Resources\Spaces\SpaceResource;
use App\Filament\Shared\Community\Pages\PostPage;
use App\Models\Post;
use App\Models\User;
use App\Support\Community\CommunityAccess;
use App\Support\Community\FeedQuery;
use App\Support\Search\SearchHit;
use App\Support\Search\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Posts (Phase 9 contract §6.1): participants see FeedQuery::visibleTo (PostPolicy::view for a participant: their
 * institution, spaces they may read, hidden posts only to their author and the moderators). In `/admin`, holders of
 * Moderate:Post see every post of the institution view whose space still exists, hidden ones included (as the posts
 * relation manager of SpaceResource, which is where the hit leads). Trashed posts never match.
 */
final class PostsSource extends PanelSource
{
    public const array COLUMNS = ['posts.title', 'posts.body'];

    public function __construct(private readonly FeedQuery $feed) {}

    public function type(): SearchType
    {
        return SearchType::Posts;
    }

    protected function availableIn(User $viewer, string $panelId): bool
    {
        if (self::isCampusPanel($panelId)) {
            return app(CommunityAccess::class)->canParticipate($viewer);
        }

        return self::adminHolds($viewer, $panelId, 'Moderate:Post') && $viewer->checkPermissionTo('Update:Space');
    }

    /**
     * @return Builder<Post>
     */
    public function query(User $viewer, SearchTerm $term): Builder
    {
        $query = $this->inAdminPanel()
            ? Post::query()->select('posts.*')->whereHas('space')->with('space:id,uuid')
            : $this->feed->visibleTo($viewer);

        return self::newestFirst($term->apply($query, self::COLUMNS), 'created_at');
    }

    public function toHit(Model $record, string $panelId): SearchHit
    {
        if (! $record instanceof Post) {
            throw new InvalidArgumentException('PostsSource expects a post.');
        }

        $excerpt = self::excerpt($record->body);
        $title = trim((string) $record->title);

        return new SearchHit(
            type: $this->type(),
            title: $title !== '' ? $title : Str::limit((string) $excerpt, 80, '…'),
            excerpt: $excerpt,
            url: $panelId === 'admin' && $record->space !== null
                ? SpaceResource::getUrl('edit', ['record' => $record->space], panel: 'admin')
                : PostPage::getUrl(['post' => $record], panel: $panelId),
            date: $record->created_at,
        );
    }
}
