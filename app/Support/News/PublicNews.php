<?php

namespace App\Support\News;

use App\Enums\Locale;
use App\Enums\NewsCategory;
use App\Models\NewsPost;
use App\Support\Community\ContentSanitizer;
use App\Support\PublicSite\ImageSource;
use App\Support\PublicSite\LocalizedValue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Reads of the public news pages (Phase 8 contract §6, ADR P8-F): published articles (publication date reached, not
 * trashed), featured first then newest. Every article shows in every locale: a missing translation falls back to
 * Arabic and the payload carries its `*_lang` only when it differs from the page's locale (the element's `lang`).
 * Never depends on the viewer, so the output can be cached.
 */
final class PublicNews
{
    public function __construct(private readonly ContentSanitizer $sanitizer) {}

    /**
     * @return LengthAwarePaginator<int, NewsPost>
     */
    public function paginate(?NewsCategory $category, int $perPage = 12): LengthAwarePaginator
    {
        return $this->query()
            ->when($category !== null, fn (Builder $query): Builder => $query->where('category', $category?->value))
            ->featuredFirst()
            ->paginate(max(1, $perPage))
            ->withQueryString();
    }

    /**
     * A published article by slug.
     */
    public function findBySlug(string $slug): ?NewsPost
    {
        return $this->query()->where('slug', $slug)->first();
    }

    /**
     * The newest published articles of the same category, the article itself excluded.
     *
     * @return Collection<int, NewsPost>
     */
    public function related(NewsPost $post, int $limit = 3): Collection
    {
        return $this->query()
            ->where('category', $post->category->value)
            ->whereKeyNot($post->getKey())
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * The card of an article in a locale (index, related articles).
     *
     * @return array{slug: string, url: string, title: string, title_lang: string|null, excerpt: string|null, excerpt_lang: string|null, category: string, category_label: string, published_at: string|null, is_featured: bool, image: array<string, mixed>|null}
     */
    public function card(NewsPost $post, Locale $locale): array
    {
        $title = $this->localized($post->getTranslations('title'), $locale);
        $excerpt = $this->localized($this->excerpts($post), $locale);

        return [
            'slug' => $post->slug,
            'url' => $post->url($locale),
            'title' => $title['text'] ?? $post->slug,
            'title_lang' => $title['lang'] ?? null,
            'excerpt' => $excerpt['text'] ?? null,
            'excerpt_lang' => $excerpt['lang'] ?? null,
            'category' => $post->category->value,
            'category_label' => (string) $post->category->getLabel(),
            'published_at' => $post->published_at?->toIso8601String(),
            'is_featured' => $post->is_featured,
            'image' => $this->image($post, $title['text'] ?? $post->slug),
        ];
    }

    /**
     * The article page payload: the card plus the sanitized body (and its language).
     *
     * @return array<string, mixed>
     */
    public function article(NewsPost $post, Locale $locale): array
    {
        $body = $this->localized($post->getTranslations('body'), $locale);

        return [
            ...$this->card($post, $locale),
            'body' => $this->sanitizer->sanitize($body['text'] ?? ''),
            'body_lang' => $body['lang'] ?? null,
            'updated_at' => $post->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Excerpts per locale: the entered ones, else a plain-text excerpt of the body of that locale.
     *
     * @return array<string, string>
     */
    public function excerpts(NewsPost $post): array
    {
        $excerpts = array_filter($post->getTranslations('excerpt'), fn (mixed $text): bool => is_string($text) && trim($text) !== '');

        if ($excerpts !== []) {
            return $excerpts;
        }

        $fromBody = [];

        foreach ($post->getTranslations('body') as $locale => $html) {
            $text = is_string($html) ? $this->sanitizer->excerpt($html, 180) : '';

            if ($text !== '') {
                $fromBody[(string) $locale] = $text;
            }
        }

        return $fromBody;
    }

    /**
     * The `card` cover as the public pages render images (ImageSource shape), or null.
     *
     * @return array<string, mixed>|null
     */
    public function image(NewsPost $post, string $alt): ?array
    {
        $url = $post->coverUrl('card');

        return $url === null ? null : (new ImageSource($url, null, null, 1200, 630, $alt))->toArray();
    }

    /**
     * Text in the locale (Arabic fallback); `lang` only when it came from another locale.
     *
     * @return array{text: string, lang: string|null}|null
     */
    public function localized(mixed $translations, Locale $locale): ?array
    {
        $resolved = LocalizedValue::resolveWithLang($translations, $locale->value);

        if ($resolved === null) {
            return null;
        }

        return ['text' => $resolved['text'], 'lang' => $resolved['lang'] === $locale->value ? null : $resolved['lang']];
    }

    /**
     * @return Builder<NewsPost>
     */
    private function query(): Builder
    {
        return NewsPost::query()->published()->with('media');
    }
}
