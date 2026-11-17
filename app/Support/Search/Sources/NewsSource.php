<?php

namespace App\Support\Search\Sources;

use App\Enums\SearchType;
use App\Filament\Admin\Resources\News\NewsPostResource;
use App\Models\NewsPost;
use App\Models\User;
use App\Support\PublicSite\LocalizedUrl;
use App\Support\PublicSite\LocalizedValue;
use App\Support\Search\SearchHit;
use App\Support\Search\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Platform news (Phase 9 contract §6.1). Members of every panel see the published articles, which open on the public
 * `/news/{slug}` page (NewsPolicy only guards the admin resource). In `/admin`, holders of ViewAny:NewsPost (the media
 * cell included) see every article, drafts too, which open in NewsPostResource. Title and excerpt are translatable
 * JSON columns matched on their raw text (ADR P9-A).
 */
final class NewsSource extends PanelSource
{
    public const array COLUMNS = ['news_posts.title', 'news_posts.excerpt'];

    public function type(): SearchType
    {
        return SearchType::News;
    }

    protected function availableIn(User $viewer, string $panelId): bool
    {
        if (in_array($panelId, ['student', 'teacher', 'partner'], true)) {
            return true;
        }

        return self::adminHolds($viewer, $panelId, 'ViewAny:NewsPost') && $viewer->checkPermissionTo('Update:NewsPost');
    }

    /**
     * @return Builder<NewsPost>
     */
    public function query(User $viewer, SearchTerm $term): Builder
    {
        $query = NewsPost::query()->select(['news_posts.id', 'news_posts.uuid', 'news_posts.slug', 'news_posts.title', 'news_posts.excerpt', 'news_posts.published_at', 'news_posts.created_at']);

        if (! $this->inAdminPanel()) {
            $query->published();
        }

        return self::newestFirst($term->apply($query, self::COLUMNS), 'published_at');
    }

    public function toHit(Model $record, string $panelId): SearchHit
    {
        if (! $record instanceof NewsPost) {
            throw new InvalidArgumentException('NewsSource expects a news post.');
        }

        $locale = app()->getLocale();
        $title = LocalizedValue::resolveWithLang($record->getTranslations('title'), $locale);
        $excerpt = LocalizedValue::resolveWithLang($record->getTranslations('excerpt'), $locale);
        $excerptText = trim((string) ($excerpt['text'] ?? ''));

        return new SearchHit(
            type: $this->type(),
            title: (string) ($title['text'] ?? $record->slug),
            excerpt: $excerptText === '' ? null : Str::limit($excerptText, self::EXCERPT_LENGTH, '…'),
            url: $panelId === 'admin'
                ? NewsPostResource::getUrl('edit', ['record' => $record], panel: 'admin')
                : LocalizedUrl::route('news.show', ['slug' => $record->slug]),
            date: $record->published_at ?? $record->created_at,
            titleLang: $title !== null && $title['lang'] !== $locale ? $title['lang'] : null,
        );
    }
}
