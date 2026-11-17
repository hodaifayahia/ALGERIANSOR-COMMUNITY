<?php

namespace App\Support\News;

use App\Models\NewsPost;
use App\Support\PublicSite\Featured\FeaturedContentProvider;
use App\Support\PublicSite\Modules;

/**
 * Live items of the `news_social.news` slot (Phase 8 contract §6): published articles, featured first then newest, in
 * the shape documented on NewsSocialPresenter::present(). Titles and excerpts are passed as translations (the
 * presenter resolves them in the page's locale, Arabic fallback); the URL is the unprefixed article path, which the
 * presenter localises. Never depends on the viewer, so the home page stays cacheable.
 */
final class NewsFeaturedProvider implements FeaturedContentProvider
{
    public function __construct(private readonly PublicNews $news) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function items(string $locale, int $limit): array
    {
        if (! Modules::available('news')) {
            return [];
        }

        return NewsPost::query()
            ->published()
            ->featuredFirst()
            ->with('media')
            ->limit(max(1, $limit))
            ->get()
            ->map(fn (NewsPost $post): array => [
                'key' => $post->uuid,
                'title' => $post->getTranslations('title'),
                'excerpt' => $this->news->excerpts($post),
                'published_at' => $post->published_at?->toIso8601String(),
                'author' => null,
                'image' => $this->news->image($post, (string) $post->getTranslation('title', $locale)),
                'url' => route('news.show', ['slug' => $post->slug], absolute: false),
            ])
            ->values()
            ->all();
    }
}
